<?php

namespace Database\Factories;

use App\Enums\SettlementStatus;
use App\Models\CodSettlement;
use App\Models\Shipment;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CodSettlement>
 */
class CodSettlementFactory extends Factory
{
    protected $model = CodSettlement::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'shipment_id' => Shipment::factory(),
            'expected_amount' => 1500.00,
            'courier_fee' => 0.00,
            'received_amount' => 0.00,
            'status' => SettlementStatus::Pending,
            'settled_on' => null,
            'note' => null,
        ];
    }
}
