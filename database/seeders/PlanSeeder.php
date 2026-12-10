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
                'price_bdt' => 0,
                'order_limit' => 50,
                'product_limit' => 15,
                'user_limit' => 1,
                'features' => ['courier' => false, 'reports' => false, 'storefront' => false],
                'is_active' => true,
            ],
            [
                'name' => 'Basic',
                'slug' => 'basic',
                'price_bdt' => 499,
                'order_limit' => 1000,
                'product_limit' => 50,
                'user_limit' => 3,
                'features' => ['courier' => true, 'reports' => false, 'storefront' => true],
                'is_active' => true,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'price_bdt' => 999,
                'order_limit' => null,
                'product_limit' => null,
                'user_limit' => 10,
                'features' => ['courier' => true, 'reports' => true, 'storefront' => true],
                'is_active' => true,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
