<?php

namespace App\Jobs;

use App\Enums\CourierStatus;
use App\Enums\OrderStatus;
use App\Models\Shipment;
use App\Models\Tenant;
use App\Services\Courier\CourierManager;
use App\Services\OrderService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncShipmentStatus implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 1800;

    public function uniqueId(): string
    {
        return "{$this->tenantId}:{$this->shipmentId}";
    }

    public function __construct(
        public readonly int $shipmentId,
        public readonly int $tenantId,
    ) {}

    public function handle(CourierManager $courierManager, OrderService $orderService): void
    {
        $context = app(TenantContext::class);
        $previousTenantId = $context->id();
        $context->set($this->tenantId);

        try {
            $shipment = Shipment::query()->with('order')->find($this->shipmentId);

            if (! $shipment || ! $shipment->order || $shipment->order->status !== OrderStatus::Shipped) {
                return;
            }

            $tenant = Tenant::query()->find($this->tenantId);
            if (! $tenant) {
                return;
            }

            $driver = $courierManager->driver($tenant, $shipment->courier_name);
            $status = $driver->fetchStatus($shipment);

            $shipment->update([
                'delivery_status' => $status,
                'last_synced_at' => now(),
            ]);

            if ($status === CourierStatus::Delivered) {
                $orderService->transition(
                    $shipment->order,
                    OrderStatus::Delivered,
                    null,
                    "Delivered via {$shipment->courier_name}",
                );
            } elseif ($status === CourierStatus::Returned) {
                $orderService->transition(
                    $shipment->order,
                    OrderStatus::Returned,
                    null,
                    "Returned via {$shipment->courier_name}",
                    true,
                );
            }
        } finally {
            $context->set($previousTenantId);
        }
    }
}
