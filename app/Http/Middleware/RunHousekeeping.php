<?php

namespace App\Http\Middleware;

use App\Services\Family\FamilyDataService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Lazy cleanup without a scheduler container: at most once an hour, after a
 * response has been sent, families whose deletion grace period is over are
 * purged. `php artisan families:purge` does the same from a cron job.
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

        try {
            app(FamilyDataService::class)->purgeDueFamilies();
        } catch (Throwable $e) {
            Log::error('Housekeeping failed.', ['exception' => $e::class, 'message' => $e->getMessage()]);
        }
    }
}
