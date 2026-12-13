<?php

namespace App\Support;

/**
 * Brand assets (favicon, PWA icons). Icon URLs carry ICON_VERSION as a query
 * string, so browsers and installed apps load new icons after a colour change
 * instead of keeping the cached ones. Raise it whenever scripts/build-icons.sh
 * produces new files, together with the icon URLs in public/manifest.webmanifest.
 */
final class Brand
{
    public const ICON_VERSION = '2';

    public const THEME_COLOR = '#4a2343';

    public static function asset(string $path): string
    {
        return '/'.ltrim($path, '/').'?v='.self::ICON_VERSION;
    }
}
