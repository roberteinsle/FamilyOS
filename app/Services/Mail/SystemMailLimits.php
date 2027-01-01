<?php

namespace App\Services\Mail;

use App\Support\Email;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Daily limits for system mail to people who have no account yet
 * (config('familyos.mail_limits'), 0 = no limit), on top of the rate limits
 * per visitor. Sign-in links of existing accounts never count, so using up a
 * limit cannot lock anyone out.
 */
class SystemMailLimits
{
    private const DAY = 86400;

    /** Counts one invitation; refuses it when the address or the instance has had enough today. */
    public function takeInvitation(string $email): void
    {
        if (! $this->take('invitation-to:'.$this->hash($email), 'invitations_per_address')) {
            throw ValidationException::withMessages(['email' => __('This address has already been invited several times today. Please try again tomorrow.')]);
        }

        if (! $this->take('invitations', 'invitations')) {
            Log::warning('Daily limit for invitation mails reached.');

            throw ValidationException::withMessages(['email' => __('No more invitations can be sent today. Please try again tomorrow.')]);
        }
    }

    /** Counts one registration link; false when the address or the instance has had enough today. */
    public function takeRegistration(string $email): bool
    {
        if (! $this->take('registration-to:'.$this->hash($email), 'registrations_per_address')) {
            return false;
        }

        if (! $this->take('registrations', 'registrations')) {
            Log::warning('Daily limit for registration mails reached.');

            return false;
        }

        return true;
    }

    /** Counts one request for an invitation (a confirmation mail); independent of the address, so it reveals nothing. */
    public function takeAccessRequest(): void
    {
        if (! $this->take('access-requests', 'access_requests')) {
            Log::warning('Daily limit for requests for an invitation reached.');

            throw ValidationException::withMessages(['email' => __('No more requests can be sent today. Please try again tomorrow.')]);
        }
    }

    /** Counts one confirmation mail; false when the address has had enough today. */
    public function takeAccessConfirmation(string $email): bool
    {
        return $this->take('access-confirmation-to:'.$this->hash($email), 'access_requests_per_address');
    }

    /** An admin deleted the request: the address may ask again right away. */
    public function forgetAccessConfirmations(string $email): void
    {
        RateLimiter::clear('system-mail:access-confirmation-to:'.$this->hash($email));
    }

    private function take(string $key, string $limit): bool
    {
        $max = (int) config("familyos.mail_limits.{$limit}");

        // hit() counts atomically, so parallel requests cannot slip past the limit.
        return $max <= 0 || RateLimiter::hit('system-mail:'.$key, self::DAY) <= $max;
    }

    private function hash(string $email): string
    {
        return hash('sha256', Email::normalize($email));
    }
}
