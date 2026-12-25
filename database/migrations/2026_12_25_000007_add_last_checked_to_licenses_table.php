<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            if (! Schema::hasColumn('licenses', 'last_checked_at')) {
                $table->timestamp('last_checked_at')->nullable();
            }
            if (! Schema::hasColumn('licenses', 'last_checked_ip')) {
                $table->string('last_checked_ip', 45)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            if (Schema::hasColumn('licenses', 'last_checked_at')) {
                $table->dropColumn('last_checked_at');
            }
            if (Schema::hasColumn('licenses', 'last_checked_ip')) {
                $table->dropColumn('last_checked_ip');
            }
        });
    }
};
