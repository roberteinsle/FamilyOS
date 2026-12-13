<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Order: the language in the path of a public page (/de, /de/legal/…), then the
 * signed-in user's language, then the language a guest chose (the last public
 * page they opened or an old ?lang= link, kept in the session), then the browser
 * language (Accept-Language), then English.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys((array) config('familyos.locales'));
        $userLocale = $request->user()?->locale;

        $pathLocale = $request->route('locale');
        $fromPath = is_string($pathLocale) && in_array($pathLocale, $supported, true) ? $pathLocale : null;
        $chosen = $fromPath ?? $request->query('lang');

        if (is_string($chosen) && in_array($chosen, $supported, true) && $request->hasSession()) {
            $request->session()->put('locale', $chosen);
        }

        $guestLocale = $request->hasSession() ? $request->session()->get('locale') : null;

        $locale = match (true) {
            $fromPath !== null => $fromPath,
            in_array($userLocale, $supported, true) => $userLocale,
            in_array($guestLocale, $supported, true) => $guestLocale,
            default => $request->getPreferredLanguage($supported) ?? $supported[0],
        };

        app()->setLocale($locale);

        return $next($request);
    }
}
