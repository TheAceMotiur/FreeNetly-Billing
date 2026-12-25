<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * FreeNetly is a web control panel license, not a hosting sales tool.
     * Remove the old reseller wording and flag from the Pro plan.
     */
    public function up(): void
    {
        DB::table('plans')->where('slug', 'pro')->update([
            'description' => 'For larger server setups. Includes API access and priority support.',
            'features' => json_encode(['5 server IPs', 'API access', 'Priority support']),
            'allows_reseller' => false,
        ]);

        DB::table('plans')->update(['allows_reseller' => false]);
    }

    public function down(): void
    {
        // The old wording is removed on purpose. Nothing to restore.
    }
};
