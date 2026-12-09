<?php

namespace App\Services\Courier;

use App\Enums\CourierStatus;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Courier\DTOs\ShipmentResult;
use Illuminate\Support\Str;

class MockCourierDriver implements CourierDriver
{
    public function name(): string
    {
        return 'mock';
    }

    public function createShipment(Order $order): ShipmentResult
    {
        return new ShipmentResult(
            trackingCode: 'MOCK-'.strtoupper(Str::random(8)),
            raw: [
                'driver' => 'mock',
                'order_number' => $order->order_number,
                'cod_amount' => (string) $order->cod_amount,
            ],
        );
    }

    public function fetchStatus(Shipment $shipment): CourierStatus
    {
        $simulated = $shipment->courier_response['simulated'] ?? null;

        return match ($simulated) {
            'delivered' => CourierStatus::Delivered,
            'returned' => CourierStatus::Returned,
            default => CourierStatus::InTransit,
        };
    }
}
