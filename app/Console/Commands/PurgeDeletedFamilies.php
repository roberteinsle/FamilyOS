<?php

namespace App\Console\Commands;

use App\Services\Access\AccessRequestService;
use App\Services\Auth\AppTokenService;
use App\Services\Auth\MagicLinkService;
use App\Services\Auth\ReviewAccess;
use App\Services\Family\FamilyDataService;
use App\Services\Family\InvitationService;
use App\Services\Recipes\Import\RecipeImportService;
use Illuminate\Console\Command;

/**
 * Removes families whose deletion grace period is over, expired sign-in links
 * and invitations nobody accepted. The app also does
 * this lazily once an hour (RunHousekeeping); a cron job or a Coolify
 * scheduled task with this command makes it independent of traffic.
 */
class PurgeDeletedFamilies extends Command
{
    protected $signature = 'families:purge';

    protected $description = 'Delete families whose grace period is over, expired sign-in links and invitations';

    public function handle(FamilyDataService $data, MagicLinkService $magicLinks, InvitationService $invitations, RecipeImportService $imports, AppTokenService $appTokens, AccessRequestService $accessRequests, ReviewAccess $review): int
    {
        $this->info("Purged {$data->purgeDueFamilies()} families.");
        $this->info("Deleted {$magicLinks->purgeExpired()} expired sign-in links.");
        $this->info("Deleted {$invitations->purgeExpired()} expired invitations.");
        $this->info("Deleted {$accessRequests->purgeExpired()} old requests for an invitation.");
        $this->info("Deleted {$appTokens->purgeExpired()} expired app sign-ins.");
        $this->info("Deleted {$imports->purgeExpired()} old recipe drafts.");
        $this->info("Deleted {$review->retire()} review accounts that were switched off.");

        return self::SUCCESS;
    }
}
