<?php

namespace App\Support;

/**
 * URLs of the public landing page, one per language. English is the default
 * language and lives on "/", the others on "/?lang=xx" (see SetLocale).
 * Used by the landing page (canonical, hreflang) and by sitemap.xml.
 */
class LandingPage
{
    /** @return array<string, string> locale => absolute URL */
    public static function urls(): array
    {
        $locales = array_keys((array) config('familyos.locales'));
        $default = $locales[0] ?? 'en';

        $urls = [];
        foreach ($locales as $locale) {
            $urls[$locale] = $locale === $default ? url('/') : url('/').'?lang='.$locale;
        }

        return $urls;
    }

    public static function url(string $locale): string
    {
        return self::urls()[$locale] ?? url('/');
    }

    /** Open Graph locale (en_US …) for a UI language. */
    public static function ogLocale(string $locale): string
    {
        return match ($locale) {
            'de' => 'de_DE',
            'fr' => 'fr_FR',
            'es' => 'es_ES',
            default => 'en_US',
        };
    }

    /** Link to the source code, only when it is an https URL. */
    public static function sourceUrl(): ?string
    {
        $url = config('familyos.source_url');

        return is_string($url) && str_starts_with($url, 'https://') ? $url : null;
    }
}
