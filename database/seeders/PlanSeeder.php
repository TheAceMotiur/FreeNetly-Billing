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
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'For one server or small panel.',
                'price_monthly' => 9.00,
                'price_yearly' => 90.00,
                'price_lifetime' => null,
                'max_ips' => 1,
                'features' => ['1 server IP', 'Core control panel features', 'Email support'],
                'sort_order' => 1,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'description' => 'For growing teams with more servers.',
                'price_monthly' => 29.00,
                'price_yearly' => 290.00,
                'price_lifetime' => null,
                'max_ips' => 5,
                'features' => ['5 server IPs', 'All core features', 'Priority support'],
                'sort_order' => 2,
            ],
            [
                'name' => 'Lifetime',
                'slug' => 'lifetime',
                'description' => 'Pay once and use it forever.',
                'price_monthly' => 0,
                'price_yearly' => 0,
                'price_lifetime' => 199.00,
                'max_ips' => 10,
                'features' => ['10 server IPs', 'All core features', 'Lifetime updates', 'Priority support'],
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
