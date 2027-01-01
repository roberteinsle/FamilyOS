<?php

namespace App\Services\Access;

use App\Mail\AccessConfirmationMail;
use App\Mail\AccessInvitationMail;
use App\Mail\AccessReceivedMail;
use App\Mail\AccessRequestedMail;
use App\Models\AccessRequest;
use App\Models\User;
use App\Services\Auth\MagicLinkService;
use App\Services\Mail\SystemMailLimits;
use App\Support\Email;
use App\Support\SecureToken;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

use function Illuminate\Support\defer;

/**
 * People ask for an invitation to this instance and confirm their address; only
 * then an admin hears about it and sends an invitation or declines. An invited address may create an account until the invitation
 * ends (MagicLinkService::mayRegister); the link in the mail leads to a magic
 * link for exactly that address, like an invitation into a family.
 */
class AccessRequestService
{
    /** Requests are deleted this many days after the decision. */
    public const KEEP_DAYS = 30;

    /** The confirmation link works this long; a request nobody confirms is then deleted. */
    public const CONFIRM_DAYS = 7;

    public function __construct(private readonly SystemMailLimits $limits, private readonly RegistrationSettings $settings) {}

    /**
     * Stores a request and asks for a confirmation of the address. Callers run this after the response
     * (defer) and always show the same message, so nothing reveals whether the
     * address is known. Only its owner learns more, by mail: an existing account
     * and an invited person get a sign-in link, someone who is waiting reads that
     * the request has arrived; a declined person gets nothing. Sending the form
     * again before confirming replaces the details and the link.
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

        if ($request?->status() === AccessRequest::STATUS_DECLINED) {
            return;
        }

        if ($request?->status() === AccessRequest::STATUS_INVITED) {
            app(MagicLinkService::class)->request($email, $locale);

            return;
        }

        // Nobody can fill a stranger's mailbox with this form.
        if (! $this->limits->takeAccessConfirmation($email)) {
            return;
        }

        // Requests from before the confirmation existed have no hash: their address still has to be confirmed.
        if ($request?->status() === AccessRequest::STATUS_NEW && $request->confirmation_hash !== null) {
            $this->mail($request, new AccessReceivedMail($request->first_name, $this->settings->decider()));

            return;
        }

        [$token, $hash] = SecureToken::generate();
        $request ??= new AccessRequest;
        $request->forceFill([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $email,
            'phone' => $data['phone'] ?? null,
            'message' => $data['message'],
            'locale' => $locale,
            'confirmed_at' => null,
            'confirmation_hash' => $hash,
            'confirmation_expires_at' => now()->addDays(self::CONFIRM_DAYS),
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

        $this->mail($request, new AccessConfirmationMail($this->confirmationUrl($token), $request->first_name));
    }

    /** Whether the link from the confirmation mail works; also after it was used, until it expires. */
    public function canConfirm(string $token): bool
    {
        return SecureToken::isWellFormed($token) && $this->confirmable($token)->exists();
    }

    /**
     * Confirms the address; the admins and the person then get their mails after
     * the response. A second click changes nothing and sends nothing.
     */
    public function confirm(string $token): bool
    {
        if (! $this->canConfirm($token)) {
            return false;
        }

        // Atomic, so a double click does not send the mails twice.
        if ($this->confirmable($token)->whereNull('confirmed_at')->update(['confirmed_at' => now()]) === 1) {
            $request = $this->confirmable($token)->first();

            // Someone who joined through a family in the meantime needs no invitation.
            if ($request !== null && $request->accepted_at === null) {
                defer(function () use ($request): void {
                    $this->notifyAdmins($request);
                    $this->mail($request, new AccessReceivedMail($request->first_name, $this->settings->decider()));
                });
            }
        }

        return true;
    }

    /** Sends the invitation, or a new one; the link of an earlier mail stops working. */
    public function invite(AccessRequest $request): void
    {
        if ($request->accepted_at !== null || $request->confirmed_at === null) {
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

        $this->mail($request, new AccessInvitationMail($this->url($token), $request->first_name));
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

    /**
     * Frees the address for a new request at once; an invitation already sent
     * stops working, an account that exists stays.
     */
    public function delete(AccessRequest $request): void
    {
        $this->limits->forgetAccessConfirmations($request->email);
        $request->delete();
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
        return $this->confirmed()->whereNull('decided_at')->count();
    }

    /**
     * What admins see: an address nobody confirmed stays out of the list.
     *
     * @return Builder<AccessRequest>
     */
    public function confirmed(): Builder
    {
        return AccessRequest::query()->whereNotNull('confirmed_at');
    }

    public function purgeExpired(): int
    {
        return AccessRequest::query()->where('decided_at', '<=', now()->subDays(self::KEEP_DAYS))->delete()
            + AccessRequest::query()->whereNull('confirmed_at')->where('confirmation_expires_at', '<=', now())->delete();
    }

    // Host of both links only from APP_URL, never from the request (host header poisoning).
    public function url(string $token): string
    {
        return rtrim((string) config('app.url'), '/').'/invite/'.$token;
    }

    public function confirmationUrl(string $token): string
    {
        return rtrim((string) config('app.url'), '/').'/request-invitation/'.$token;
    }

    /** @return Builder<AccessRequest> */
    private function confirmable(string $token): Builder
    {
        return AccessRequest::query()
            ->where('confirmation_hash', SecureToken::hash($token))
            ->where('confirmation_expires_at', '>', now());
    }

    private function mail(AccessRequest $request, Mailable $mail): void
    {
        try {
            Mail::to($request->email)->locale($request->locale)->send($mail);
        } catch (Throwable $e) {
            // Standard: report a failed mail, never undo the action. The token is not in the message.
            report($e);
        }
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
