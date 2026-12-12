<?php

namespace App\Support;

/** Where the admin area (Filament panel "admin") lives and how it is reached. */
final class AdminArea
{
    /** Session key: this session proved the user with a passkey (sign-in, confirmation or new passkey). */
    public const PASSKEY_VERIFIED = 'auth.passkey_verified';

    /** Path without slashes, e.g. "verwaltung". */
    public static function path(): string
    {
        return (string) config('familyos.admin_path');
    }

    public static function url(): string
    {
        return url(self::path());
    }
}
