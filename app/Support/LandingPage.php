<?php

namespace App\Support;

/**
 * URLs of the public pages, one per language: the landing page lives on
 * "/en", "/de", "/fr", "/es", the legal pages below it ("/de/legal/imprint").
 * "/" itself only sends guests to their language (x-default) and shows
 * signed-in users their dashboard. Used by the landing page (canonical,
 * hreflang, language links), sitemap.xml and llms.txt.
 */
class LandingPage
{
    /** @return list<string> UI languages, the first is the default. */
    public static function locales(): array
    {
        return array_map('strval', array_keys((array) config('familyos.locales')));
    }

    /** Route constraint for the {locale} path segment of public pages. */
    public static function localePattern(): string
    {
        return implode('|', array_map(fn (string $locale): string => preg_quote($locale, '#'), self::locales()));
    }

    public static function isLocale(mixed $locale): bool
    {
        return is_string($locale) && in_array($locale, self::locales(), true);
    }

    /** @return array<string, string> locale => absolute URL */
    public static function urls(): array
    {
        $urls = [];
        foreach (self::locales() as $locale) {
            $urls[$locale] = route('landing', ['locale' => $locale]);
        }

        return $urls;
    }

    public static function url(string $locale): string
    {
        return self::urls()[$locale] ?? self::defaultUrl();
    }

    /** "/": redirects guests to the landing page in their language (hreflang x-default). */
    public static function defaultUrl(): string
    {
        return url('/');
    }

    /** The default language (English); x-default is only announced while it is indexed. */
    public static function defaultLocale(): string
    {
        return self::locales()[0] ?? 'en';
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

    /** Self-hosting guide in the wiki next to the source code (GitHub only). */
    public static function guideUrl(): ?string
    {
        $url = self::sourceUrl();

        return $url !== null && parse_url($url, PHP_URL_HOST) === 'github.com' ? rtrim($url, '/').'/wiki/Self-hosting' : null;
    }

    /** Link to the source code, only when it is an https URL. */
    public static function sourceUrl(): ?string
    {
        $url = config('familyos.source_url');

        return is_string($url) && str_starts_with($url, 'https://') ? $url : null;
    }
}
