<?php

namespace App\Services\Courier;

use App\Models\Order;
use App\Support\Phone;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

final class PathaoCourierDriver extends MerchantCourierDriver implements DestinationCourier
{
    public function name(): string
    {
        return 'pathao';
    }

    private function client(): PendingRequest
    {
        $profile = $this->setting->profile;
        $http = $this->http('https://api-hermes.pathao.com/aladdin/api/v1');
        $key = 'pathao:'.$this->setting->id.':'.hash('sha256', $this->setting->getRawOriginal('profile'));
        $cached = Cache::get($key);
        if (! $cached) {
            $response = (clone $http)->post('issue-token', [
                'client_id' => $profile['client_id'],
                'client_secret' => $profile['client_secret'],
                'username' => $profile['username'],
                'password' => $profile['password'],
                'grant_type' => 'password',
            ])->throw();
            $token = $response->json('access_token');
            if (! is_string($token) || blank($token)) {
                throw new RuntimeException('Pathao authorization failed.');
            }
            $cached = encrypt($token);
            Cache::put($key, $cached, max(1, min(3600, (int) $response->json('expires_in', 300) - 60)));
        }

        return $http->withToken(decrypt($cached))->afterResponse(function ($response) use ($key) {
            if ($response->unauthorized()) {
                Cache::forget($key);
            }
        });
    }

    public function checkConnection(): bool
    {
        return is_array($this->client()->get('stores')->throw()->json('data'));
    }

    public function destinations(string $level, ?int $parent): array
    {
        $endpoint = match ($level) {
            'city' => 'countries/1/city-list',
            'zone' => "cities/{$parent}/zone-list",
            'area' => "zones/{$parent}/area-list",
        };
        $data = $this->client()->get($endpoint)->throw()->json('data');

        return $this->options($data['data'] ?? $data, $level.'_id', $level.'_name');
    }

    public function quote(array $parcel, string $cod): float
    {
        $price = $this->client()->post('merchant/price-plan', [
            'store_id' => (int) $this->setting->profile['store_id'],
            'recipient_city' => (int) $parcel['city_id'],
            'recipient_zone' => (int) $parcel['zone_id'],
            'item_type' => 2,
            'delivery_type' => 48,
            'item_weight' => $parcel['weight_g'] / 1000,
        ])->throw()->json('data');

        return $this->amount($price['final_price'] ?? null);
    }

    protected function book(Order $order, string $invoice): mixed
    {
        $customer = $order->customer;
        $tenant = $this->setting->tenant;
        $payload = [
            'store_id' => (int) $this->setting->profile['store_id'],
            'merchant_order_id' => $invoice,
            'sender_name' => $tenant->shop_name,
            'sender_phone' => Phone::normalize($tenant->owner_phone),
            'recipient_name' => $customer->name,
            'recipient_phone' => Phone::normalize($customer->phone),
            'recipient_address' => $customer->address,
            'recipient_city' => (int) $this->parcel['city_id'],
            'recipient_zone' => (int) $this->parcel['zone_id'],
            'delivery_type' => 48,
            'item_type' => 2,
            'item_quantity' => $order->items->sum('quantity'),
            'item_weight' => $this->parcel['weight_g'] / 1000,
            'amount_to_collect' => (float) $order->cod_amount,
        ];
        if (! empty($this->parcel['area_id'])) {
            $payload['recipient_area'] = (int) $this->parcel['area_id'];
        }

        return $this->client()->post('orders', $payload)->throw()->json('data.consignment_id');
    }

    protected function status(string $trackingCode): mixed
    {
        $data = $this->client()->get("orders/{$trackingCode}/info")->throw()->json('data');

        return $data['order_status_slug'] ?? $data['order_status'] ?? null;
    }
}
