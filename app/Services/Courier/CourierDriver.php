<?php

namespace App\Services\Courier;

use App\Enums\CourierStatus;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Courier\DTOs\ShipmentResult;

interface CourierDriver
{
    public function name(): string;

    /**
     * Create a parcel at the courier and return its tracking details.
     */
    public function createShipment(Order $order): ShipmentResult;

    /**
     * Ask the courier for the current status of a parcel.
     */
    public function fetchStatus(Shipment $shipment): CourierStatus;
}
