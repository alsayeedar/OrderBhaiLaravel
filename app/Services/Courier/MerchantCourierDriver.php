<?php

namespace App\Services\Courier;

use App\Enums\CourierStatus;
use App\Models\CourierSetting;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Courier\DTOs\ShipmentResult;
use App\Support\Phone;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class MerchantCourierDriver implements CourierDriver
{
    public function __construct(protected readonly CourierSetting $setting, protected readonly array $parcel = []) {}

    abstract protected function book(Order $order, string $invoice): mixed;

    abstract protected function status(string $trackingCode): mixed;

    protected function options(array $rows, string $id, string $name): array
    {
        return collect($rows)->filter(fn ($row) => is_numeric($row[$id] ?? null) && filled($row[$name] ?? null))
            ->map(fn ($row) => ['id' => (int) $row[$id], 'name' => $row[$name]])
            ->sortBy('name')->values()->all();
    }

    protected function amount(mixed $amount): float
    {
        if (! is_numeric($amount) || $amount < 0) {
            throw new RuntimeException('Price unavailable.');
        }

        return (float) $amount;
    }

    protected function http(string $url): PendingRequest
    {
        return Http::baseUrl($url)->acceptJson()->asJson()->withoutRedirecting()->connectTimeout(3)->timeout(10);
    }

    public function createShipment(Order $order): ShipmentResult
    {
        $customer = $order->customer;
        if (! config('orderbhai.'.$this->name().'_enabled') || ! $this->setting->is_active
            || $order->tenant_id !== $this->setting->tenant_id || ! $customer
            || $customer->tenant_id !== $order->tenant_id || blank($order->recipient_name)
            || blank($order->recipient_address) || ! Phone::isValid($order->recipient_phone)) {
            throw new RuntimeException('Check courier settings and recipient details.');
        }

        $invoice = "OB-{$order->tenant_id}-{$order->id}";
        $code = $this->book($order, $invoice);
        if (! is_string($code) || blank($code) || strlen($code) > 80) {
            throw new RuntimeException('No valid tracking code received.');
        }

        return new ShipmentResult($code, ['invoice' => $invoice]);
    }

    public function fetchStatus(Shipment $shipment): CourierStatus
    {
        if ($shipment->tenant_id !== $this->setting->tenant_id || $shipment->courier_name !== $this->name() || blank($shipment->tracking_code)) {
            throw new RuntimeException('Invalid shipment.');
        }

        $status = $this->status(rawurlencode($shipment->tracking_code));
        if (! is_string($status) || blank($status)) {
            throw new RuntimeException('No parcel status received.');
        }

        return match (str_replace([' ', '_'], '-', strtolower(trim($status)))) {
            'delivered' => CourierStatus::Delivered,
            'returned', 'returned-to-merchant' => CourierStatus::Returned,
            'cancelled', 'canceled' => CourierStatus::Cancelled,
            'pending', 'pickup-pending', 'pickup-requested', 'order-created' => CourierStatus::Pending,
            'picked-up', 'in-transit', 'on-the-way', 'ready-for-delivery', 'delivery-in-progress',
            'out-for-delivery', 'agent-returning', 'return-in-progress' => CourierStatus::InTransit,
            default => CourierStatus::Unknown,
        };
    }
}
