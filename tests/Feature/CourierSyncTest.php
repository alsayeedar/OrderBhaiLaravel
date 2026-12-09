<?php

use App\Enums\CourierStatus;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Jobs\SyncShipmentStatus;
use App\Models\CourierSetting;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Courier\MockCourierDriver;
use App\Services\OrderService;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->seed(PlanSeeder::class);
});

function setupShopForCourier(string $planSlug = 'basic'): array
{
    $plan = Plan::query()->where('slug', $planSlug)->firstOrFail();
    $tenant = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $plan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();
    $product = Product::factory()->create([
        'tenant_id' => $tenant->id,
        'price' => 1200,
        'stock_qty' => 10,
    ]);

    $orderService = app(OrderService::class);
    $order = $orderService->create($tenant, $owner, [
        'customer_phone' => '01712345678',
        'customer_name' => 'Rahima Akter',
        'customer_address' => 'House 12, Road 4, Mirpur 10, Dhaka',
        'items' => [['product_id' => $product->id, 'quantity' => 2]],
        'delivery_charge' => 100,
    ]);
    $order = $orderService->transition($order, OrderStatus::Confirmed, $owner, 'Confirmed');

    return [$tenant, $owner, $product, $order];
}

test('dispatch creates a shipment and moves the order to shipped', function () {
    [$tenant, $owner, $product, $order] = setupShopForCourier('basic');

    $this->actingAs($owner)
        ->post("/orders/{$order->id}/dispatch", ['courier' => 'mock'])
        ->assertRedirect("/orders/{$order->id}");

    $order->refresh();
    $shipment = Shipment::withoutGlobalScopes()->where('order_id', $order->id)->first();

    expect($order->status)->toBe(OrderStatus::Shipped)
        ->and($order->shipped_at)->not->toBeNull()
        ->and($shipment)->not->toBeNull()
        ->and($shipment->courier_name)->toBe('mock')
        ->and($shipment->tracking_code)->toStartWith('MOCK-')
        ->and($shipment->delivery_status)->toBe(CourierStatus::InTransit);
});

test('a failing courier driver leaves the order confirmed with no shipment', function () {
    [$tenant, $owner, $product, $order] = setupShopForCourier('basic');

    $this->app->instance(MockCourierDriver::class, new class extends MockCourierDriver
    {
        public function createShipment(Order $order): \App\Services\Courier\DTOs\ShipmentResult
        {
            throw new RuntimeException('Courier API unreachable');
        }
    });

    $this->actingAs($owner)
        ->from("/orders/{$order->id}")
        ->post("/orders/{$order->id}/dispatch", ['courier' => 'mock'])
        ->assertRedirect("/orders/{$order->id}")
        ->assertSessionHasErrors('courier');

    expect($order->fresh()->status)->toBe(OrderStatus::Confirmed)
        ->and(Shipment::withoutGlobalScopes()->where('order_id', $order->id)->exists())->toBeFalse();
});

test('Free plan cannot dispatch orders to a courier', function () {
    [$tenant, $owner, $product, $order] = setupShopForCourier('free');

    $this->actingAs($owner)
        ->from("/orders/{$order->id}")
        ->post("/orders/{$order->id}/dispatch", ['courier' => 'mock'])
        ->assertRedirect("/orders/{$order->id}")
        ->assertSessionHasErrors('courier');

    expect($order->fresh()->status)->toBe(OrderStatus::Confirmed);
});

test('sync job updates shipment and transitions order to delivered or returned', function () {
    [$tenant, $owner, $product, $order] = setupShopForCourier('basic');

    $orderService = app(OrderService::class);
    $order = $orderService->dispatch($order, $owner, 'mock');
    $shipment = $order->shipment;

    // Simulate delivered via UI endpoint (runs SyncShipmentStatus synchronously)
    $this->actingAs($owner)
        ->post("/orders/{$order->id}/simulate", ['outcome' => 'delivered'])
        ->assertRedirect("/orders/{$order->id}");

    $order->refresh();
    $shipment->refresh();

    expect($order->status)->toBe(OrderStatus::Delivered)
        ->and($order->delivered_at)->not->toBeNull()
        ->and($shipment->delivery_status)->toBe(CourierStatus::Delivered)
        ->and($shipment->delivered_at)->not->toBeNull()
        ->and($shipment->last_synced_at)->not->toBeNull();
});

test('sync command dispatches jobs only for shipped orders', function () {
    Queue::fake();

    [$tenant, $owner, $product, $confirmedOrder] = setupShopForCourier('basic');
    $orderService = app(OrderService::class);

    $shippedOrder = $orderService->create($tenant, $owner, [
        'customer_phone' => '01812345678',
        'customer_name' => 'Karim',
        'customer_address' => 'House 8, Road 2, Banani, Dhaka',
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
    ]);
    $shippedOrder = $orderService->transition($shippedOrder, OrderStatus::Confirmed, $owner);
    $shippedOrder = $orderService->dispatch($shippedOrder, $owner, 'mock');

    $this->artisan('shipments:sync')->assertSuccessful();

    Queue::assertPushed(SyncShipmentStatus::class, function (SyncShipmentStatus $job) use ($shippedOrder, $tenant) {
        return $job->shipmentId === $shippedOrder->shipment->id
            && $job->tenantId === $tenant->id;
    });
    Queue::assertPushed(SyncShipmentStatus::class, 1);
});

test('returned order increments customer returned_count and restores stock only when requested', function () {
    [$tenant, $owner, $product, $order1] = setupShopForCourier('basic');
    $orderService = app(OrderService::class);

    // Product started at 10; order1 took 2 -> stock is 8
    $order1 = $orderService->dispatch($order1, $owner, 'mock');

    $this->actingAs($owner)
        ->post("/orders/{$order1->id}/mark-returned", ['restock' => '1'])
        ->assertRedirect("/orders/{$order1->id}");

    expect($order1->fresh()->status)->toBe(OrderStatus::Returned)
        ->and($order1->customer->fresh()->returned_count)->toBe(1)
        ->and($product->fresh()->stock_qty)->toBe(10);

    // Second order for same customer, returned WITHOUT restock
    $order2 = $orderService->create($tenant, $owner, [
        'customer_phone' => '01712345678',
        'customer_name' => 'Rahima Akter',
        'customer_address' => 'House 12, Road 4, Mirpur 10, Dhaka',
        'items' => [['product_id' => $product->id, 'quantity' => 3]],
    ]);
    $order2 = $orderService->transition($order2, OrderStatus::Confirmed, $owner);
    $order2 = $orderService->dispatch($order2, $owner, 'mock');

    $this->actingAs($owner)
        ->post("/orders/{$order2->id}/mark-returned", ['restock' => '0'])
        ->assertRedirect("/orders/{$order2->id}");

    expect($order2->fresh()->status)->toBe(OrderStatus::Returned)
        ->and($order2->customer->fresh()->returned_count)->toBe(2)
        ->and($product->fresh()->stock_qty)->toBe(7);
});

test('courier credentials are encrypted at rest and never rendered in full in HTML', function () {
    [$tenant, $owner] = setupShopForCourier('basic');

    $rawApiKey = 'sf-live-api-secret-99887766';
    $rawSecret = 'sf-live-secret-key-55443322';

    $this->actingAs($owner)
        ->put('/settings/couriers', [
            'default_courier' => 'mock',
            'steadfast_api_key' => $rawApiKey,
            'steadfast_secret_key' => $rawSecret,
        ])
        ->assertRedirect('/settings');

    $rawRow = DB::table('courier_settings')
        ->where('tenant_id', $tenant->id)
        ->where('courier', 'steadfast')
        ->first();

    expect($rawRow)->not->toBeNull()
        ->and($rawRow->api_key)->not->toBe($rawApiKey)
        ->and($rawRow->secret_key)->not->toBe($rawSecret);

    $setting = CourierSetting::withoutGlobalScopes()
        ->where('tenant_id', $tenant->id)
        ->where('courier', 'steadfast')
        ->firstOrFail();

    expect($setting->api_key)->toBe($rawApiKey)
        ->and($setting->secret_key)->toBe($rawSecret);

    $this->actingAs($owner)
        ->get('/settings')
        ->assertOk()
        ->assertDontSee($rawApiKey)
        ->assertDontSee($rawSecret)
        ->assertSee('7766')
        ->assertSee('3322');
});
