<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->boolean('allows_api')->default(false)->after('max_ips');
            $table->boolean('allows_reseller')->default(false)->after('allows_api');
        });

        // Old paid plans keep API access and the reseller system.
        DB::table('plans')
            ->where('price_monthly', '>', 0)
            ->orWhere('price_lifetime', '>', 0)
            ->update(['allows_api' => true, 'allows_reseller' => true]);
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['allows_api', 'allows_reseller']);
        });
    }
};
