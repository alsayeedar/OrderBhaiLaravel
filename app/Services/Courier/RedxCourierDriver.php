<?php

namespace App\Services\Courier;

use App\Models\Order;
use App\Support\Phone;
use Illuminate\Http\Client\PendingRequest;

final class RedxCourierDriver extends MerchantCourierDriver implements DestinationCourier
{
    public function name(): string
    {
        return 'redx';
    }

    private function client(): PendingRequest
    {
        return $this->http('https://openapi.redx.com.bd/v1.0.0-beta')
            ->withHeaders(['API-ACCESS-TOKEN' => 'Bearer '.$this->setting->profile['token']]);
    }

    private function stores(): array
    {
        return $this->client()->get('pickup/stores')->throw()->json('pickup_stores');
    }

    public function checkConnection(): bool
    {
        return is_array($this->stores());
    }

    public function destinations(string $level, ?int $parent): array
    {
        if ($level !== 'area') {
            throw new \InvalidArgumentException('RedX uses delivery areas.');
        }

        return $this->options($this->client()->get('areas')->throw()->json('areas'), 'id', 'name');
    }

    public function quote(array $parcel, string $cod): float
    {
        $stores = collect($this->stores());
        $id = $this->setting->profile['store_id'] ?? null;
        $store = $id ? $stores->firstWhere('id', $id) : $stores->sole();
        if (empty($store['area_id'])) {
            throw new \RuntimeException('Pickup area unavailable.');
        }
        $data = $this->client()->get('charge/charge_calculator', [
            'delivery_area_id' => $parcel['area_id'],
            'pickup_area_id' => $store['area_id'],
            'cash_collection_amount' => $cod,
            'weight' => $parcel['weight_g'],
        ])->throw()->json();

        return $this->amount($data['deliveryCharge'] ?? null) + $this->amount($data['codCharge'] ?? null);
    }

    protected function book(Order $order, string $invoice): mixed
    {
        $customer = $order->customer;
        $payload = [
            'customer_name' => $customer->name,
            'customer_phone' => Phone::normalize($customer->phone),
            'customer_address' => $customer->address,
            'delivery_area' => $this->parcel['area_name'],
            'delivery_area_id' => (int) $this->parcel['area_id'],
            'merchant_invoice_id' => $invoice,
            'cash_collection_amount' => (string) $order->cod_amount,
            'parcel_weight' => (string) $this->parcel['weight_g'],
            'value' => (string) $this->parcel['declared_value'],
        ];
        if (! empty($this->setting->profile['store_id'])) {
            $payload['pickup_store_id'] = (string) $this->setting->profile['store_id'];
        }

        return $this->client()->post('parcel', $payload)->throw()->json('tracking_id');
    }

    protected function status(string $trackingCode): mixed
    {
        return $this->client()->get("parcel/info/{$trackingCode}")->throw()->json('parcel.status');
    }
}
