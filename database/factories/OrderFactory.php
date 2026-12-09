<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 500, 4000);
        $delivery = 100.00;
        $discount = 0.00;
        $total = $subtotal + $delivery - $discount;
        $advance = 0.00;
        $cod = $total - $advance;

        return [
            'tenant_id' => Tenant::factory(),
            'order_number' => 'OB-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'customer_id' => Customer::factory(),
            'created_by' => User::factory(),
            'status' => OrderStatus::Pending,
            'subtotal' => $subtotal,
            'delivery_charge' => $delivery,
            'discount' => $discount,
            'total_amount' => $total,
            'advance_paid' => $advance,
            'cod_amount' => $cod,
            'notes' => null,
        ];
    }
}
