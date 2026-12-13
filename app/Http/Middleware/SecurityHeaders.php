<?php

namespace App\Http\Middleware;

use App\Support\LandingPage;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Public paths search engines and AI crawlers may index, next to the landing
     * page in each language (/en, /de …, see LandingPage); every other response
     * gets X-Robots-Tag: noindex. "/" only redirects guests to their language.
     */
    public const INDEXABLE_PATHS = ['/', 'robots.txt', 'sitemap.xml', 'llms.txt'];

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $headers = $response->headers;

        // Alpine/Livewire (Filament) need 'unsafe-eval' and inline styles.
        $vite = app()->isLocal() ? ' http://localhost:5173 ws://localhost:5173' : '';
        $headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'".$vite,
            "style-src 'self' 'unsafe-inline'".$vite,
            "img-src 'self' data: blob:",
            "font-src 'self' data:".$vite,
            "connect-src 'self'".$vite,
            // FilePond (Filament uploads) reads image metadata in a blob: worker.
            "worker-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]));
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Token pages set "no-referrer" themselves (NoReferrer) and keep it.
        if (! $headers->has('Referrer-Policy')) {
            $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        // App, sign-in, API and admin stay out of search engines, also for non-HTML responses.
        if (! in_array($request->path(), self::INDEXABLE_PATHS, true) && ! LandingPage::isLocale($request->path())) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        // Behind Cloudflare/Traefik the request may arrive as plain HTTP; APP_URL tells the truth.
        if ($request->isSecure() || (app()->isProduction() && str_starts_with((string) config('app.url'), 'https://'))) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
