<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Turn the reseller system back on for Pro. The control panel checks
     * allows_reseller from the license API to show its reseller tools.
     */
    public function up(): void
    {
        DB::table('plans')->where('slug', 'pro')->update([
            'allows_reseller' => true,
            'description' => 'For larger server setups. Includes API access, reseller system and priority support.',
            'features' => json_encode(['5 server IPs', 'API access', 'Reseller system', 'Priority support']),
        ]);

        DB::table('plans')->where('slug', 'free')->update([
            'allows_reseller' => false,
        ]);
    }

    public function down(): void
    {
        DB::table('plans')->where('slug', 'pro')->update([
            'allows_reseller' => false,
            'description' => 'For larger server setups. Includes API access and priority support.',
            'features' => json_encode(['5 server IPs', 'API access', 'Priority support']),
        ]);
    }
};
