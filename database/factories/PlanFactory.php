<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    public function definition(): array
    {
        return [
            'name' => 'Free',
            'slug' => fake()->unique()->slug(2),
            'price_bdt' => 0,
            'order_limit' => 50,
            'product_limit' => 15,
            'user_limit' => 1,
            'features' => ['courier' => false, 'reports' => false, 'storefront' => false],
            'is_active' => true,
        ];
    }
}
