<?php

namespace App\Services\Auth;

use App\Mail\MagicLinkMail;
use App\Models\Invitation;
use App\Models\MagicLink;
use App\Models\User;
use App\Services\Access\AccessRequestService;
use App\Services\Family\InvitationAlreadyUsed;
use App\Services\Family\InvitationService;
use App\Services\Mail\SystemMailLimits;
use App\Support\Email;
use App\Support\Registration;
use App\Support\SecureToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

class MagicLinkService
{
    /** Requests per address within the decay window; extra requests are dropped silently. */
    private const PER_EMAIL_ATTEMPTS = 3;

    private const PER_EMAIL_DECAY_SECONDS = 600;

    public function __construct(private InvitationService $invitations, private SystemMailLimits $limits, private AccessRequestService $accessRequests) {}

    /**
     * Sends a sign-in (or registration) link if the address may receive one.
     * Callers run this after the response (defer) and always show the same
     * message, so the response reveals nothing about the address. A native app
     * passes its challenge; only that app can exchange the link (AppTokenService).
     */
    public function request(string $email, string $locale, ?Invitation $invitation = null, ?string $appChallenge = null): void
    {
        $email = Email::normalize($email);

        if ($email === '' || ! $this->withinEmailLimit($email)) {
            return;
        }

        if ($invitation !== null && (! $invitation->isOpen() || ! $this->invitations->allowsEmail($invitation, $email))) {
            $invitation = null;
        }

        $user = User::query()->where('email', $email)->first();

        // The sample account for app reviews only opens with its code (ReviewAccess); nobody reads its mail.
        if ($user?->is_review === true || ($user === null && ! $this->mayRegister($email, $invitation))) {
            return;
        }

        // New addresses only; invited people and the admin are always let in.
        if ($user === null && $invitation === null && ! Email::isAdminEmail($email) && ! $this->accessRequests->isInvited($email) && ! $this->limits->takeRegistration($email)) {
            return;
        }

        [$token, $hash] = SecureToken::generate();

        DB::transaction(function () use ($email, $hash, $locale, $invitation, $appChallenge) {
            // A new request invalidates all older open links of this address.
            MagicLink::query()->where('email', $email)->whereNull('used_at')->delete();

            $link = new MagicLink;
            $link->forceFill([
                'email' => $email,
                'invitation_id' => $invitation?->id,
                'token_hash' => $hash,
                'locale' => $locale,
                'app_challenge' => $appChallenge,
                'expires_at' => now()->addMinutes((int) config('familyos.magic_link_ttl')),
            ])->save();
        });

        try {
            $mailLocale = $this->supportedLocale($user?->locale) ?? $locale;
            Mail::to($email)->locale($mailLocale)->send(new MagicLinkMail($this->url($token, $appChallenge !== null), $user === null));
        } catch (Throwable $e) {
            // Standard: report a failed mail, never undo the action. The token is not in the message.
            report($e);
        }
    }

    public function url(string $token, bool $forApp = false): string
    {
        // Host only from APP_URL, never from the request (host header poisoning).
        return rtrim((string) config('app.url'), '/').($forApp ? '/app/login/' : '/login/').$token;
    }

    /** Returns the link if it can still be used, without consuming it (confirmation page). */
    public function findUsable(string $token): ?MagicLink
    {
        if (! SecureToken::isWellFormed($token)) {
            return null;
        }

        return MagicLink::query()
            ->where('token_hash', SecureToken::hash($token))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    public function wouldCreateAccount(MagicLink $link): bool
    {
        return ! User::query()->where('email', $link->email)->exists();
    }

    /**
     * New accounts confirm the minimum age, unless a parent already agreed to
     * the account of an invited child. Existing accounts are never asked.
     */
    public function needsAgeConfirmation(MagicLink $link): bool
    {
        $invitation = $link->invitation;

        return $this->wouldCreateAccount($link)
            && ! ($invitation !== null && $invitation->isOpen() && $invitation->parental_consent_at !== null);
    }

    /**
     * Consumes the link atomically and returns the user to sign in, or null.
     * A double click cannot sign in twice: only one UPDATE ... WHERE used_at IS NULL wins.
     *
     * @throws ValidationException when a new account lacks the age confirmation; the link stays usable
     */
    public function consume(string $token, bool $ageConfirmed = false): ?User
    {
        $link = $this->findUsable($token);

        if ($link === null) {
            return null;
        }

        try {
            return DB::transaction(fn () => $this->claim($link, $ageConfirmed));
        } catch (InvitationAlreadyUsed) {
            return null;
        }
    }

    /** Deletes expired links, so addresses that never finished signing up do not stay. */
    public function purgeExpired(): int
    {
        return MagicLink::query()->where('expires_at', '<=', now())->delete();
    }

    private function claim(MagicLink $link, bool $ageConfirmed): ?User
    {
        $claimed = MagicLink::query()
            ->whereKey($link->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->update(['used_at' => now()]);

        if ($claimed !== 1) {
            return null;
        }

        $invitation = $link->invitation;
        $user = User::query()->where('email', $link->email)->first();

        if ($user === null) {
            if (! $this->mayRegister($link->email, $invitation)) {
                return null;
            }

            $needsAge = $this->needsAgeConfirmation($link);
            if ($needsAge && ! $ageConfirmed) {
                // Rolls the claim back: nothing is stored and the link can be used again.
                throw ValidationException::withMessages(['age_confirmed' => __('Please confirm that you are at least :age years old.', ['age' => config('familyos.minimum_age')])]);
            }

            $user = new User;
            $user->forceFill([
                'email' => $link->email,
                'locale' => $link->locale,
                'age_confirmed_at' => $needsAge ? now() : null,
            ])->save();
        }

        // Joining fails quietly if the account already has a family; the sign-in still works.
        if ($invitation !== null && $invitation->isOpen()) {
            $this->invitations->accept($invitation, $user);
        }

        // An invitation to this instance works once.
        $this->accessRequests->markJoined($user->email);

        $user->forceFill([
            'email_verified_at' => $user->email_verified_at ?? now(),
            'last_login_at' => now(),
            'is_admin' => $user->is_admin || Email::isAdminEmail($user->email),
        ])->save();

        // A successful sign-in removes every other link of this address.
        MagicLink::query()->where('email', $link->email)->whereKeyNot($link->id)->delete();

        return $user;
    }

    private function mayRegister(string $email, ?Invitation $invitation): bool
    {
        if (Email::isAdminEmail($email) || Registration::isOpen() || $this->accessRequests->isInvited($email)) {
            return true;
        }

        return $invitation !== null
            && $invitation->isOpen()
            && $this->invitations->allowsEmail($invitation, $email);
    }

    private function supportedLocale(?string $locale): ?string
    {
        return $locale !== null && array_key_exists($locale, (array) config('familyos.locales')) ? $locale : null;
    }

    private function withinEmailLimit(string $email): bool
    {
        $key = 'magic-link-email:'.hash('sha256', $email);

        if (RateLimiter::tooManyAttempts($key, self::PER_EMAIL_ATTEMPTS)) {
            return false;
        }

        RateLimiter::hit($key, self::PER_EMAIL_DECAY_SECONDS);

        return true;
    }
}
