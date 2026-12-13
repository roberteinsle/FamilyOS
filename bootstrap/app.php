<?php

use App\Http\Middleware\CloudflareRealIp;
use App\Http\Middleware\RunHousekeeping;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Real visitor IP first, so rate limits count visitors and not the proxy.
        $middleware->prepend(CloudflareRealIp::class);
        $middleware->append(SecurityHeaders::class);

        // Trust the proxy chain for the scheme only. The client IP comes from
        // CF-Connecting-IP, the host for links from APP_URL.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_PORT,
        );

        // The PWA calls /api with its session cookie (Sanctum SPA authentication).
        $middleware->statefulApi();

        $middleware->redirectUsersTo('/');

        $middleware->web(append: [
            SetLocale::class,
            'throttle:global',
            RunHousekeeping::class,
        ]);
        $middleware->api(append: [SetLocale::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
