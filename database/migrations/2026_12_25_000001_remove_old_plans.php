<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Only Free and Pro are on sale. Remove old plans (Starter, Lifetime, ...)
     * when nothing uses them, and hide the rest so old orders stay intact.
     */
    public function up(): void
    {
        $keep = ['free', 'pro'];

        $plans = DB::table('plans')->whereNotIn('slug', $keep)->get();

        foreach ($plans as $plan) {
            $used = DB::table('orders')->where('plan_id', $plan->id)->exists()
                || DB::table('licenses')->where('plan_id', $plan->id)->exists();

            if ($used) {
                DB::table('plans')->where('id', $plan->id)->update([
                    'is_active' => false,
                    'price_lifetime' => null,
                    'polar_product_monthly' => null,
                    'polar_product_yearly' => null,
                    'polar_product_lifetime' => null,
                ]);
            } else {
                DB::table('plans')->where('id', $plan->id)->delete();
            }
        }

        DB::table('plans')->whereIn('slug', $keep)->update([
            'is_active' => true,
            'price_lifetime' => null,
            'polar_product_lifetime' => null,
        ]);
    }

    public function down(): void
    {
        // Old plans are removed on purpose. Nothing to restore.
    }
};
