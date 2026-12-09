<?php

namespace Database\Factories;

use App\Enums\CourierStatus;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'order_id' => Order::factory(),
            'courier_name' => 'mock',
            'tracking_code' => 'MOCK-'.strtoupper(Str::random(8)),
            'delivery_status' => CourierStatus::InTransit,
            'courier_response' => ['driver' => 'mock'],
            'dispatched_at' => now(),
        ];
    }
}
