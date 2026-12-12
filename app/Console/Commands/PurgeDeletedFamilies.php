<?php

namespace App\Console\Commands;

use App\Services\Family\FamilyDataService;
use Illuminate\Console\Command;

/**
 * Removes families whose deletion grace period is over. The app also does
 * this lazily once an hour (RunHousekeeping); a cron job or a Coolify
 * scheduled task with this command makes it independent of traffic.
 */
class PurgeDeletedFamilies extends Command
{
    protected $signature = 'families:purge';

    protected $description = 'Delete families for good whose deletion grace period is over';

    public function handle(FamilyDataService $data): int
    {
        $this->info("Purged {$data->purgeDueFamilies()} families.");

        return self::SUCCESS;
    }
}
