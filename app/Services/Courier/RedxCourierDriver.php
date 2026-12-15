<?php

namespace App\Services\Courier;

use App\Models\Order;
use App\Support\Phone;
use Illuminate\Http\Client\PendingRequest;

final class RedxCourierDriver extends MerchantCourierDriver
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
