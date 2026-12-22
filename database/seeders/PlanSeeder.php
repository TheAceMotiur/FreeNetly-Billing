<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Free',
                'slug' => 'free',
                'description' => 'For your own server. Personal use only.',
                'price_monthly' => 0.00,
                'price_yearly' => 0.00,
                'price_lifetime' => null,
                'max_ips' => 1,
                'allows_api' => false,
                'allows_reseller' => false,
                'features' => ['Use on your own server', 'Core control panel features', 'Community support'],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'description' => 'For hosting businesses. Includes API access and the reseller system.',
                'price_monthly' => 20.00,
                'price_yearly' => 216.00,
                'price_lifetime' => null,
                'max_ips' => 5,
                'allows_api' => true,
                'allows_reseller' => true,
                'features' => ['5 server IPs', 'Sell hosting with the reseller system', 'API access', 'Priority support'],
                'is_active' => true,
                'sort_order' => 2,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }

        // Only Free and Pro are on sale now. Old plans stay for their licenses.
        Plan::whereNotIn('slug', ['free', 'pro'])->update(['is_active' => false]);
    }
}
