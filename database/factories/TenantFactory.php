<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'shop_name' => Str::limit($name, 100, ''),
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 9999),
            'owner_phone' => '017'.fake()->numerify('########'),
            'address' => fake()->streetAddress().', Dhaka',
            'status' => 'active',
            'next_order_number' => 1,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => 'suspended']);
    }
}
