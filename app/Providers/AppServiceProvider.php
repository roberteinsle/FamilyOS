<?php

namespace App\Providers;

use App\Http\Responses\AdminLogoutResponse;
use App\Http\Responses\PasskeyConfirmationResponse;
use App\Http\Responses\PasskeyLoginResponse;
use App\Services\Ai\AiProviders;
use App\Services\Ai\AnthropicProvider;
use App\Services\Ai\GoogleProvider;
use App\Services\Ai\OpenAiProvider;
use App\Services\Ai\OpenRouterProvider;
use App\Services\Auth\AppTokenService;
use App\Services\Push\PushSender;
use App\Services\Push\WebPushSender;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as FilamentLogoutResponseContract;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Contracts\PasskeyConfirmationResponse as PasskeyConfirmationResponseContract;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;
use Laravel\Sanctum\Events\TokenAuthenticated;

class AppServiceProvider extends ServiceProvider
{
    /** UUID route parameters: anything else is a 404 before a query runs (PostgreSQL would fail with 500). */
    public const UUID_PATTERN = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

    public function register(): void
    {
        // Passkey package: finish sign-ins and redirect within the app.
        $this->app->singleton(PasskeyLoginResponseContract::class, PasskeyLoginResponse::class);
        $this->app->singleton(PasskeyConfirmationResponseContract::class, PasskeyConfirmationResponse::class);
        // Admin area: signing out ends on the landing page, not on the sign-in page.
        $this->app->singleton(FilamentLogoutResponseContract::class, AdminLogoutResponse::class);

        $this->app->bind(PushSender::class, WebPushSender::class);
        $this->app->bind(AiProviders::class, fn () => new AiProviders([new AnthropicProvider, new OpenAiProvider, new GoogleProvider, new OpenRouterProvider]));
    }

    public function boot(): void
    {
        if ($this->app->isProduction()) {
            // Generated URLs use APP_URL, never the Host header of the request.
            URL::forceRootUrl((string) config('app.url'));
            URL::forceScheme('https');
        }

        Route::pattern('member', self::UUID_PATTERN);
        Route::pattern('task', self::UUID_PATTERN);
        Route::pattern('subtask', self::UUID_PATTERN);
        Route::pattern('image', self::UUID_PATTERN);
        Route::pattern('recipe', self::UUID_PATTERN);
        Route::pattern('import', self::UUID_PATTERN);

        // Row IDs of app sign-ins: digits that fit into a bigint, anything else is a 404.
        Route::pattern('appToken', '[0-9]{1,18}');

        Event::listen(function (TokenAuthenticated $event): void {
            app(AppTokenService::class)->extend($event->token);
        });

        $this->configureRateLimits();
    }

    private function configureRateLimits(): void
    {
        RateLimiter::for('global', fn (Request $request) => Limit::perMinute(120)->by((string) $request->ip()));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by('api:'.($request->user()->id ?? $request->ip())));

        // Requesting links: per IP here, per address inside MagicLinkService.
        RateLimiter::for('magic-link-request', fn (Request $request) => [
            Limit::perMinute(5)->by('ml-req:'.$request->ip()),
            Limit::perHour(30)->by('ml-req-h:'.$request->ip()),
        ]);

        // Each request for an invitation mails the admin; the daily limit is in SystemMailLimits.
        RateLimiter::for('access-request', fn (Request $request) => [
            Limit::perMinute(3)->by('access-req:'.$request->ip()),
            Limit::perHour(10)->by('access-req-h:'.$request->ip()),
        ]);

        RateLimiter::for('magic-link-consume', fn (Request $request) => Limit::perMinute(10)->by('ml-use:'.$request->ip()));

        // The fixed code of the review account: few tries, it is copied from a note.
        RateLimiter::for('code-login', fn (Request $request) => [
            Limit::perMinute(5)->by('code-login:'.$request->ip()),
            Limit::perHour(20)->by('code-login-h:'.$request->ip()),
        ]);

        // Generous: an offline client replays its whole queue at once.
        RateLimiter::for('task-write', fn (Request $request) => Limit::perMinute(60)->by('task:'.($request->user()->id ?? $request->ip())));
        // Uploads decode and re-encode photos: stricter than other task writes.
        RateLimiter::for('task-image', fn (Request $request) => Limit::perMinute(20)->by('task-image:'.($request->user()->id ?? $request->ip())));
        RateLimiter::for('member-avatar', fn (Request $request) => Limit::perMinute(10)->by('avatar:'.($request->user()->id ?? $request->ip())));
        // Filling the list is many quick taps.
        RateLimiter::for('shopping-write', fn (Request $request) => Limit::perMinute(240)->by('shopping:'.($request->user()->id ?? $request->ip())));
        // Saving a recipe may re-encode a photo in two sizes.
        RateLimiter::for('recipe-write', fn (Request $request) => Limit::perMinute(30)->by('recipe:'.($request->user()->id ?? $request->ip())));
        // Fetches a page and asks the AI; the daily limit per family is in FamilyAiService.
        RateLimiter::for('recipe-import', fn (Request $request) => [
            Limit::perMinute(6)->by('recipe-import:'.($request->user()->id ?? $request->ip())),
            Limit::perDay(100)->by('recipe-import-d:'.($request->user()->id ?? $request->ip())),
        ]);
        // Every save or test asks the provider: no guessing of keys through this server.
        RateLimiter::for('ai-key', fn (Request $request) => Limit::perHour(10)->by('ai-key:'.($request->user()->id ?? $request->ip())));
        RateLimiter::for('push-subscription', fn (Request $request) => Limit::perMinute(10)->by('push:'.($request->user()->id ?? $request->ip())));
        // Export builds the whole family's data: a few per hour are plenty.
        RateLimiter::for('export', fn (Request $request) => Limit::perHour(10)->by('export:'.($request->user()->id ?? $request->ip())));
        // Test mails connect to an outside server: a few per hour.
        RateLimiter::for('mail-test', fn (Request $request) => Limit::perHour(5)->by('mail-test:'.($request->user()->id ?? $request->ip())));
        RateLimiter::for('family-write', fn (Request $request) => Limit::perMinute(30)->by('family:'.($request->user()->id ?? $request->ip())));

        // Invitations send mail: per user per minute and per day.
        RateLimiter::for('invite', fn (Request $request) => [
            Limit::perMinute(5)->by('invite:'.($request->user()->id ?? $request->ip())),
            Limit::perDay(30)->by('invite-d:'.($request->user()->id ?? $request->ip())),
        ]);
    }
}
