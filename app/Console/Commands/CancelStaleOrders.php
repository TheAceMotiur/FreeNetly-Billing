<?php

namespace App\Console\Commands;

use App\Services\BillingService;
use Illuminate\Console\Command;

class CancelStaleOrders extends Command
{
    protected $signature = 'orders:cancel-stale';

    protected $description = 'Cancel pending unpaid orders older than the configured number of days';

    public function handle(BillingService $billing): int
    {
        $count = $billing->cancelStalePendingOrders();

        $this->info('Cancelled '.$count.' old pending order(s).');

        return self::SUCCESS;
    }
}
