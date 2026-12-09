<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Jobs\SyncShipmentStatus;
use App\Models\Shipment;
use Illuminate\Console\Command;

class SyncShipments extends Command
{
    protected $signature = 'shipments:sync';

    protected $description = 'Dispatch status sync jobs for all shipped orders.';

    public function handle(): int
    {
        $shipments = Shipment::withoutGlobalScopes()
            ->whereHas('order', fn ($query) => $query->where('status', OrderStatus::Shipped->value))
            ->get(['id', 'tenant_id']);

        foreach ($shipments as $shipment) {
            SyncShipmentStatus::dispatch($shipment->id, $shipment->tenant_id);
        }

        $this->info("Dispatched {$shipments->count()} shipment sync job(s).");

        return self::SUCCESS;
    }
}
