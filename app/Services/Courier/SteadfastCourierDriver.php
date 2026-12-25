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

final class SteadfastCourierDriver implements CourierDriver
{
    public function __construct(private readonly CourierSetting $setting) {}

    public function name(): string
    {
        return 'steadfast';
    }

    public function createShipment(Order $order): ShipmentResult
    {
        if (! $this->setting->is_active || ! config('orderbhai.steadfast_enabled')) {
            throw new RuntimeException('Steadfast booking is disabled.');
        }

        $customer = $order->customer;
        if (! $customer || $customer->tenant_id !== $order->tenant_id || blank($order->recipient_name)
            || blank($order->recipient_address) || ! Phone::isValid($order->recipient_phone)) {
            throw new RuntimeException('A valid recipient is required.');
        }

        $invoice = "OB-{$order->tenant_id}-{$order->id}";
        $response = $this->client($order->tenant_id)->post('create_order', [
            'invoice' => $invoice,
            'recipient_name' => $order->recipient_name,
            'recipient_phone' => Phone::normalize($order->recipient_phone),
            'recipient_address' => $order->recipient_address,
            'cod_amount' => (float) $order->cod_amount,
        ]);

        $code = $response->json('consignment.tracking_code');
        if (! $response->successful() || $response->json('status') !== 200
            || $response->json('consignment.invoice') !== $invoice
            || ! is_string($code) || blank($code)) {
            throw new RuntimeException('Steadfast booking was not confirmed.');
        }

        return new ShipmentResult($code, [
            'invoice' => $invoice,
            'consignment_id' => $response->json('consignment.consignment_id'),
        ]);
    }

    public function fetchStatus(Shipment $shipment): CourierStatus
    {
        $response = $this->client($shipment->tenant_id)
            ->get('status_by_trackingcode/'.rawurlencode($shipment->tracking_code));

        $status = $response->json('delivery_status');
        if (! $response->successful() || $response->json('status') !== 200 || ! is_string($status) || blank($status)) {
            throw new RuntimeException('Steadfast tracking is unavailable.');
        }

        // Partial deliveries and pending approvals must never settle the full COD.
        return match ($status) {
            'delivered' => CourierStatus::Delivered,
            'cancelled' => CourierStatus::Cancelled,
            'pending', 'in_review', 'hold', 'delivered_approval_pending',
            'cancelled_approval_pending', 'partial_delivered_approval_pending' => CourierStatus::Pending,
            'in_transit' => CourierStatus::InTransit,
            default => CourierStatus::Unknown,
        };
    }

    public function checkConnection(): bool
    {
        return is_numeric($this->client($this->setting->tenant_id)->get('get_balance')->throw()->json('current_balance'));
    }

    private function client(int $tenantId): PendingRequest
    {
        if ($this->setting->tenant_id !== $tenantId || blank($this->setting->api_key) || blank($this->setting->secret_key)) {
            throw new RuntimeException('Steadfast credentials are missing.');
        }

        return Http::baseUrl('https://portal.packzy.com/api/v1')
            ->acceptJson()->asJson()->withoutRedirecting()->connectTimeout(3)->timeout(10)
            ->withHeaders([
                'Api-Key' => $this->setting->api_key,
                'Secret-Key' => $this->setting->secret_key,
            ]);
    }
}
