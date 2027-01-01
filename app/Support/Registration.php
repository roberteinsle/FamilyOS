<?php

namespace App\Support;

/**
 * Who may create an account on this instance (config('familyos.registration_mode')):
 * "open" = every address, "invite" = people can ask for an invitation and an
 * admin decides, "closed" = no requests. ADMIN_EMAIL and people invited by
 * their family always get in. Anything else counts as "invite", so a typo
 * never opens the registration.
 */
final class Registration
{
    public const OPEN = 'open';

    public const INVITE = 'invite';

    public const CLOSED = 'closed';

    public static function mode(): string
    {
        $mode = strtolower(trim((string) config('familyos.registration_mode')));

        return in_array($mode, [self::OPEN, self::CLOSED], true) ? $mode : self::INVITE;
    }

    public static function isOpen(): bool
    {
        return self::mode() === self::OPEN;
    }

    public static function acceptsRequests(): bool
    {
        return self::mode() === self::INVITE;
    }
}
