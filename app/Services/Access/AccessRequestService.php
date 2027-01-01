<?php

namespace App\Services\Access;

use App\Mail\AccessInvitationMail;
use App\Mail\AccessRequestedMail;
use App\Models\AccessRequest;
use App\Models\User;
use App\Services\Auth\MagicLinkService;
use App\Services\Mail\SystemMailLimits;
use App\Support\Email;
use App\Support\SecureToken;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * People ask for an invitation to this instance, an admin sends one or
 * declines. An invited address may create an account until the invitation
 * ends (MagicLinkService::mayRegister); the link in the mail leads to a magic
 * link for exactly that address, like an invitation into a family.
 */
class AccessRequestService
{
    /** Requests are deleted this many days after the decision. */
    public const KEEP_DAYS = 30;

    public function __construct(private readonly SystemMailLimits $limits) {}

    /**
     * Stores a request and tells the admins. Callers run this after the response
     * (defer) and always show the same message, so nothing reveals whether the
     * address is known: existing accounts get a sign-in link instead, and an
     * address that is waiting, invited or declined stays as it is.
     *
     * @param  array{first_name: string, last_name: string, email: string, phone?: ?string, message: string}  $data
     */
    public function submit(array $data, string $locale): void
    {
        $email = Email::normalize($data['email']);

        if (User::query()->where('email', $email)->exists()) {
            app(MagicLinkService::class)->request($email, $locale);

            return;
        }

        $request = AccessRequest::query()->where('email', $email)->first();

        if ($request !== null && ! in_array($request->status(), [AccessRequest::STATUS_EXPIRED, AccessRequest::STATUS_JOINED], true)) {
            return;
        }

        $request ??= new AccessRequest;
        $request->forceFill([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $email,
            'phone' => $data['phone'] ?? null,
            'message' => $data['message'],
            'locale' => $locale,
            'decided_at' => null,
            'declined_at' => null,
            'token_hash' => null,
            'invitation_expires_at' => null,
            'accepted_at' => null,
            'created_at' => now(),
        ]);

        try {
            DB::transaction(fn () => $request->save());
        } catch (UniqueConstraintViolationException) {
            return; // Sent twice at the same moment.
        }

        $this->notifyAdmins($request);
    }

    /** Sends the invitation, or a new one; the link of an earlier mail stops working. */
    public function invite(AccessRequest $request): void
    {
        if ($request->accepted_at !== null) {
            return;
        }

        $this->limits->takeInvitation($request->email);
        [$token, $hash] = SecureToken::generate();

        $request->forceFill([
            'decided_at' => now(),
            'declined_at' => null,
            'token_hash' => $hash,
            'invitation_expires_at' => now()->addDays((int) config('familyos.invitation_ttl_days')),
        ])->save();

        try {
            Mail::to($request->email)->locale($request->locale)->send(new AccessInvitationMail($this->url($token), $request->first_name));
        } catch (Throwable $e) {
            // Standard: report a failed mail, never undo the action. The token is not in the message.
            report($e);
        }
    }

    /** The person is not told; an invitation already sent stops working. */
    public function decline(AccessRequest $request): void
    {
        if ($request->accepted_at !== null) {
            return;
        }

        $request->forceFill([
            'decided_at' => now(),
            'declined_at' => now(),
            'token_hash' => null,
            'invitation_expires_at' => null,
        ])->save();
    }

    /** The open invitation behind the link, or null. */
    public function findInvited(string $token): ?AccessRequest
    {
        if (! SecureToken::isWellFormed($token)) {
            return null;
        }

        return $this->invited()->where('token_hash', SecureToken::hash($token))->first();
    }

    public function isInvited(string $email): bool
    {
        return $this->invited()->where('email', Email::normalize($email))->exists();
    }

    /** Uses up the invitation once the address has an account. */
    public function markJoined(string $email): void
    {
        AccessRequest::query()
            ->where('email', Email::normalize($email))
            ->whereNull('accepted_at')
            ->update(['accepted_at' => now(), 'decided_at' => now(), 'declined_at' => null, 'token_hash' => null]);
    }

    public function forget(string $email): void
    {
        AccessRequest::query()->where('email', Email::normalize($email))->delete();
    }

    public function pendingCount(): int
    {
        return AccessRequest::query()->whereNull('decided_at')->count();
    }

    public function purgeExpired(): int
    {
        return AccessRequest::query()->where('decided_at', '<=', now()->subDays(self::KEEP_DAYS))->delete();
    }

    public function url(string $token): string
    {
        // Host only from APP_URL, never from the request (host header poisoning).
        return rtrim((string) config('app.url'), '/').'/invite/'.$token;
    }

    /** @return Builder<AccessRequest> */
    private function invited(): Builder
    {
        return AccessRequest::query()
            ->whereNull('accepted_at')
            ->whereNull('declined_at')
            ->where('invitation_expires_at', '>', now());
    }

    private function notifyAdmins(AccessRequest $request): void
    {
        $admins = User::query()->where('is_admin', true)->pluck('locale', 'email')->all();
        $first = Email::normalize(config('familyos.admin_email'));
        if ($admins === [] && $first !== '') {
            $admins = [$first => null];
        }

        foreach ($admins as $email => $locale) {
            try {
                Mail::to((string) $email)
                    ->locale($locale ?? (string) config('app.locale'))
                    ->send(new AccessRequestedMail($request->fullName()));
            } catch (Throwable $e) {
                report($e);
            }
        }
    }
}
