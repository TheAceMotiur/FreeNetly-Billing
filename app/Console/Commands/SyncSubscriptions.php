<?php

namespace App\Console\Commands;

use App\Services\BillingService;
use Illuminate\Console\Command;

class SyncSubscriptions extends Command
{
    protected $signature = 'subscriptions:sync';

    protected $description = 'Read active Polar subscriptions and fix license end dates';

    public function handle(BillingService $billing): int
    {
        $counts = $billing->syncAllSubscriptions();

        $this->info('Checked '.$counts['checked'].' subscription(s). Updated '.$counts['updated'].', revoked '.$counts['revoked'].', failed '.$counts['failed'].'.');

        return self::SUCCESS;
    }
}
