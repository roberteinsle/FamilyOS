<?php

namespace App\Http\Middleware;

use App\Services\Access\AccessRequestService;
use App\Services\Auth\AppTokenService;
use App\Services\Auth\MagicLinkService;
use App\Services\Auth\ReviewAccess;
use App\Services\Family\FamilyDataService;
use App\Services\Family\InvitationService;
use App\Services\Recipes\Import\RecipeImportService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Lazy cleanup without a scheduler container: at most once an hour, after a
 * response has been sent, families whose deletion grace period is over,
 * expired sign-in links and app sign-ins, invitations nobody accepted,
 * decided requests for an invitation, old recipe drafts and a review account
 * that was switched off are deleted.
 * `php artisan families:purge` does the same from a cron job.
 */
class RunHousekeeping
{
    public const CACHE_KEY = 'housekeeping:last-run';

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! Cache::add(self::CACHE_KEY, now()->toIso8601String(), now()->addHour())) {
            return;
        }

        // One failing step does not stop the others.
        foreach ([
            fn () => app(FamilyDataService::class)->purgeDueFamilies(),
            fn () => app(MagicLinkService::class)->purgeExpired(),
            fn () => app(InvitationService::class)->purgeExpired(),
            fn () => app(AccessRequestService::class)->purgeExpired(),
            fn () => app(AppTokenService::class)->purgeExpired(),
            fn () => app(RecipeImportService::class)->purgeExpired(),
            fn () => app(ReviewAccess::class)->retire(),
        ] as $step) {
            try {
                $step();
            } catch (Throwable $e) {
                Log::error('Housekeeping failed.', ['exception' => $e::class, 'message' => $e->getMessage()]);
            }
        }
    }
}
