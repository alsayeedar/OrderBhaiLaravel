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
use App\Services\Courier\CourierManager;
use App\Services\Courier\DTOs\ShipmentResult;
use App\Services\Courier\MockCourierDriver;
use App\Services\DashboardService;
use App\Services\OrderService;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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
        public function createShipment(Order $order): ShipmentResult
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

function configureSteadfast(Tenant $tenant): void
{
    config(['orderbhai.steadfast_enabled' => true]);
    CourierSetting::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'courier' => 'steadfast',
        'api_key' => 'test-api',
        'secret_key' => 'test-secret',
        'is_active' => true,
    ]);
}

test('Steadfast books once and only a final delivery creates COD', function () {
    [$tenant, $owner, , $order] = setupShopForCourier();
    configureSteadfast($tenant);
    $invoice = "OB-{$tenant->id}-{$order->id}";
    Http::preventStrayRequests();
    Http::fake([
        'https://portal.packzy.com/api/v1/create_order' => Http::response([
            'status' => 200,
            'consignment' => ['invoice' => $invoice, 'tracking_code' => 'SF123', 'consignment_id' => 456],
        ]),
        'https://portal.packzy.com/api/v1/status_by_trackingcode/SF123' => Http::sequence()
            ->push(['status' => 200, 'delivery_status' => 'delivered_approval_pending'])
            ->push(['status' => 200, 'delivery_status' => 'partial_delivered'])
            ->push(['status' => 200, 'delivery_status' => 'delivered']),
    ]);

    $url = "/orders/{$order->id}/dispatch";
    $this->actingAs($owner)->post($url, ['courier' => 'steadfast'])->assertSessionHasNoErrors();
    $shipment = $order->refresh()->shipment;
    expect($shipment->tracking_code)->toBe('SF123');
    Http::assertSent(fn ($request) => $request->hasHeader('Api-Key', 'test-api')
        && $request->hasHeader('Secret-Key', 'test-secret')
        && $request['invoice'] === $invoice && $request['recipient_phone'] === '01712345678'
        && $request['cod_amount'] == 2500);

    $this->post($url, ['courier' => 'steadfast'])->assertForbidden();
    Http::assertSentCount(1);
    foreach ([CourierStatus::Pending, CourierStatus::Unknown] as $status) {
        SyncShipmentStatus::dispatchSync($shipment->id, $tenant->id);
        expect($shipment->refresh()->delivery_status)->toBe($status)
            ->and($order->refresh()->status)->toBe(OrderStatus::Shipped);
        $this->assertDatabaseMissing('cod_settlements', ['shipment_id' => $shipment->id]);
    }
    SyncShipmentStatus::dispatchSync($shipment->id, $tenant->id);
    expect($order->refresh()->status)->toBe(OrderStatus::Delivered);
    $this->assertDatabaseHas('cod_settlements', ['shipment_id' => $shipment->id, 'expected_amount' => 2500]);
});

test('Steadfast failures leave the order confirmed', function (string $scenario) {
    [$tenant, $owner, , $order] = setupShopForCourier();
    configureSteadfast($tenant);
    if ($scenario === 'disabled') {
        config(['orderbhai.steadfast_enabled' => false]);
    }
    Http::fake(['*' => match ($scenario) {
        'timeout' => Http::failedConnection(),
        'rejected' => Http::response(['message' => 'private response'], 422),
        default => Http::response(['status' => 200]),
    }]);
    $this->actingAs($owner)->post("/orders/{$order->id}/dispatch", ['courier' => 'steadfast'])
        ->assertSessionHasErrors('courier');
    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($order->shipment)->toBeNull();
    if ($scenario === 'disabled') {
        Http::assertNothingSent();
    } else {
        Http::assertSentCount(1);
    }
})->with(['timeout', 'disabled', 'rejected', 'malformed']);

function merchantProfile(string $provider): array
{
    return $provider === 'pathao'
        ? ['client_id' => '123', 'client_secret' => 'private-client', 'username' => 'shop@example.test', 'password' => 'test-password', 'store_id' => '55']
        : ['token' => 'private-token', 'store_id' => '55'];
}

test('merchant booking and tracking use the selected shop profile', function (string $provider) {
    [$tenant, $owner, $product, $order] = setupShopForCourier();
    config(["orderbhai.{$provider}_enabled" => true]);
    Http::preventStrayRequests();
    $profile = merchantProfile($provider);
    $this->actingAs($owner)->put('/settings/couriers', [
        'default_courier' => $provider, $provider => $profile,
    ])->assertSessionHasNoErrors();

    $setting = CourierSetting::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('courier', $provider)->firstOrFail();
    expect($setting->getRawOriginal('profile'))->not->toContain('private-');
    $this->get('/settings')->assertOk()->assertSee('Saved')->assertDontSee('private-');
    $this->put('/settings/couriers', ['default_courier' => $provider, $provider => array_fill_keys(array_keys($profile), '')])
        ->assertSessionHasNoErrors();
    expect($setting->refresh()->profile)->toEqual($profile);
    $this->get("/orders/{$order->id}")->assertOk()->assertSee('Weight in grams');

    $pathao = $provider === 'pathao';
    $url = "/orders/{$order->id}/dispatch";
    $this->post($url, ['courier' => $provider])->assertSessionHasErrors('weight_g');
    Http::assertNothingSent();

    $path = 'https://api-hermes.pathao.com/aladdin/api/v1';
    $red = 'https://openapi.redx.com.bd/v1.0.0-beta/parcel';
    Http::fake($pathao ? [
        "$path/issue-token" => Http::response(['access_token' => 'merchant-token', 'expires_in' => 1000]),
        "$path/orders" => Http::response(['data' => ['consignment_id' => 'ABC123']], 201),
        "$path/orders/ABC123/info" => Http::sequence()
            ->push(['data' => ['order_status' => 'Partial Delivery']])
            ->push(['data' => ['order_status_slug' => 'delivered']]),
    ] : [
        $red => Http::response(['tracking_id' => 'ABC123']),
        "$red/info/ABC123" => Http::sequence()
            ->push(['parcel' => ['status' => 'agent-returning']])
            ->push(['parcel' => ['status' => 'returned']]),
    ]);

    $details = $pathao ? ['city_id' => 1, 'zone_id' => 2] : ['area_name' => 'Mirpur', 'declared_value' => 2400];
    $this->post($url, ['courier' => $provider, 'weight_g' => 750, 'area_id' => 8] + $details)
        ->assertSessionHasNoErrors();
    $shipment = $order->refresh()->shipment;
    expect($shipment->tracking_code)->toBe('ABC123')->and($shipment->courier_name)->toBe($provider);
    if ($pathao) {
        Http::assertSent(fn ($request) => $request->url() === "$path/orders"
            && $request->hasHeader('Authorization', 'Bearer merchant-token')
            && $request['item_weight'] === 0.75 && $request['item_quantity'] === 2
            && $request['recipient_zone'] === 2 && $request['amount_to_collect'] == 2500);
    } else {
        Http::assertSent(fn ($request) => $request->url() === $red
            && $request->hasHeader('API-ACCESS-TOKEN', 'Bearer private-token')
            && $request['parcel_weight'] === '750' && $request['delivery_area_id'] === 8
            && $request['value'] === '2400' && $request['cash_collection_amount'] === '2500.00');
    }
    SyncShipmentStatus::dispatchSync($shipment->id, $tenant->id);
    expect($order->refresh()->status)->toBe(OrderStatus::Shipped)->and($product->refresh()->stock_qty)->toBe(8);
    $this->assertDatabaseMissing('cod_settlements', ['shipment_id' => $shipment->id]);
    SyncShipmentStatus::dispatchSync($shipment->id, $tenant->id);
    expect($order->refresh()->status)->toBe($pathao ? OrderStatus::Delivered : OrderStatus::Returned);
    if ($pathao) {
        $this->assertDatabaseHas('cod_settlements', ['shipment_id' => $shipment->id, 'expected_amount' => 2500]);
    } else {
        expect($product->refresh()->stock_qty)->toBe(10);
    }
    Http::assertSentCount($pathao ? 4 : 3);
})->with(['pathao', 'redx']);

test('disabled and rejected merchant bookings never ship the order', function (string $provider) {
    [$tenant, $owner, , $order] = setupShopForCourier();
    config(["orderbhai.{$provider}_enabled" => false]);
    Http::fake(['*' => Http::response(['message' => 'rejected'], 401)]);
    $settings = ['default_courier' => $provider, $provider => merchantProfile($provider)];
    $this->actingAs($owner)->put('/settings/couriers', $settings)->assertSessionHasErrors('default_courier');
    $payload = ['courier' => $provider, 'weight_g' => 750, 'city_id' => 1, 'zone_id' => 2,
        'area_id' => 8, 'area_name' => 'Mirpur', 'declared_value' => 2400];
    $this->post("/orders/{$order->id}/dispatch", $payload)->assertSessionHasErrors('courier');
    Http::assertNothingSent();
    config(["orderbhai.{$provider}_enabled" => true]);
    $this->put('/settings/couriers', $settings)->assertSessionHasNoErrors();
    $this->post("/orders/{$order->id}/dispatch", $payload)->assertSessionHasErrors('courier');
    Http::assertSentCount(1);
    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed)->and($order->shipment)->toBeNull();
})->with(['pathao', 'redx']);

test('courier tools return destinations and quotes without booking', function (string $provider) {
    [$tenant, $owner, , $order] = setupShopForCourier();
    config(["orderbhai.{$provider}_enabled" => true]);
    $this->actingAs($owner)->put('/settings/couriers', [
        'default_courier' => $provider, $provider => merchantProfile($provider),
    ])->assertSessionHasNoErrors();
    Http::preventStrayRequests();
    Http::fake([
        '*/issue-token' => Http::response(['access_token' => 'demo']),
        '*/pickup/stores' => Http::response(['pickup_stores' => [['id' => 55, 'area_id' => 3]]]),
        '*/stores' => Http::response(['data' => ['data' => []]]),
        '*/areas' => Http::response(['areas' => [['id' => 4, 'name' => 'Mirpur']]]),
        '*/city-list' => Http::response(['data' => ['data' => [['city_id' => 1, 'city_name' => 'Dhaka']]]]),
        '*/cities/1/zone-list' => Http::response(['data' => ['data' => [['zone_id' => 2, 'zone_name' => 'North']]]]),
        '*/zones/2/area-list' => Http::response(['data' => ['data' => [['area_id' => 4, 'area_name' => 'Mirpur']]]]),
        '*/merchant/price-plan' => Http::response(['data' => ['final_price' => 80]]),
        '*/charge/charge_calculator*' => Http::response(['deliveryCharge' => 60, 'codCharge' => 25]),
    ]);
    $this->post("/settings/couriers/{$provider}/test")->assertSessionHas('toast', ucfirst($provider).' connection successful.');
    $this->get('/orders/batch')->assertOk()->assertSee('Estimate delivery charge');
    $lookup = "/orders/{$order->id}/courier-lookup?provider={$provider}&level=";
    if ($provider === 'pathao') {
        $this->getJson($lookup.'city')->assertJsonPath('options.0.name', 'Dhaka');
        $this->getJson($lookup.'zone&parent=1')->assertJsonPath('options.0.id', 2);
    }
    $this->getJson($lookup.'area&parent=2')->assertJsonPath('options.0.name', 'Mirpur');
    $this->getJson($lookup.'quote&area_id=4&city_id=1&zone_id=2&weight_g=750')
        ->assertJsonPath('amount', $provider === 'pathao' ? 80 : 85);
    expect($order->refresh()->shipment)->toBeNull();
    $this->actingAs(User::factory()->forTenant($tenant, UserRole::Staff)->create())
        ->getJson($lookup.'area&parent=2')->assertForbidden();
})->with(['pathao', 'redx']);

test('batch dispatch returns a tracking code and refresh syncs delivery', function () {
    [$tenant, $owner, , $order] = setupShopForCourier();
    $this->actingAs($owner)->get('/orders/batch')->assertOk()->assertSee($order->order_number);
    $this->postJson("/orders/{$order->id}/dispatch", ['courier' => 'mock'])->assertOk()->assertJsonStructure(['tracking']);
    $order->refresh()->shipment->update(['courier_response' => ['simulated' => 'delivered']]);
    $this->post("/orders/{$order->id}/refresh-tracking")->assertSessionHasNoErrors();
    expect($order->refresh()->status)->toBe(OrderStatus::Delivered);
});

test('COD balances include shortfalls without offsetting them against excess receipts', function () {
    [$tenant, $owner, , $order] = setupShopForCourier();
    $service = app(OrderService::class);
    $delivered = $service->transition($service->dispatch($order, $owner, 'mock'), OrderStatus::Delivered, $owner);
    $settlement = $delivered->shipment->codSettlement;
    $settlement->forceFill([
        'status' => 'short', 'courier_fee' => '70.50', 'received_amount' => '2200',
        'created_at' => now('Asia/Dhaka')->subDays(15)->startOfDay()->setTimezone(config('app.timezone')),
    ])->save();
    $this->actingAs($owner)->get('/cod')->assertOk()->assertViewHas('outstanding', 229.50)
        ->assertViewHas('aging', fn ($aging) => $aging['15+ days'] === 229.50);
    $metrics = app(DashboardService::class)->metrics($tenant);
    expect($metrics['outstandingCod'])->toBe(229.50)->and($metrics['agedCodCount'])->toBe(1);
    $settlement->update(['status' => 'excess', 'received_amount' => '2600']);
    expect(app(DashboardService::class)->metrics($tenant)['outstandingCod'])->toBe(0.0);
});

test('switching default courier back to mock deactivates previously active pathao or redx profile', function (string $provider) {
    [$tenant, $owner] = setupShopForCourier();
    config(["orderbhai.{$provider}_enabled" => true]);

    $this->actingAs($owner)->put('/settings/couriers', [
        'default_courier' => $provider,
        $provider => merchantProfile($provider),
    ])->assertSessionHasNoErrors();

    $this->put('/settings/couriers', [
        'default_courier' => 'mock',
        $provider => array_fill_keys(array_keys(merchantProfile($provider)), ''),
    ])->assertSessionHasNoErrors();

    $activeCouriers = CourierSetting::withoutGlobalScopes()
        ->where('tenant_id', $tenant->id)
        ->where('is_active', true)
        ->pluck('courier')
        ->all();

    expect($activeCouriers)->toBe(['mock'])
        ->and(app(CourierManager::class)->defaultCourierFor($tenant))->toBe('mock');
})->with(['pathao', 'redx']);

test('batch dispatch falls back to mock when configured courier is disabled for live booking', function () {
    [$tenant, $owner, , $order] = setupShopForCourier();
    config(['orderbhai.steadfast_enabled' => false]);

    $this->actingAs($owner)->put('/settings/couriers', [
        'default_courier' => 'steadfast',
        'steadfast_api_key' => 'sf-key',
        'steadfast_secret_key' => 'sf-secret',
    ])->assertSessionHasNoErrors();

    $this->get('/orders/batch')
        ->assertOk()
        ->assertSee($order->order_number)
        ->assertSee('Mock Courier (Demo)')
        ->assertSee('Dispatching on this page falls back to Mock Courier (Demo).');
});

test('repeat orders cannot redirect an earlier parcel', function () {
    [$tenant, $owner, $product, $order] = setupShopForCourier();
    $originalAddress = $order->customer->address;
    $second = app(OrderService::class)->create($tenant, null, [
        'customer_phone' => $order->customer->phone,
        'customer_name' => 'Another recipient',
        'customer_address' => 'New address, Chattogram',
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
    ], 'storefront');
    expect($second->customer_id)->toBe($order->customer_id)
        ->and($order->refresh()->recipient_address)->toBe($originalAddress)
        ->and($second->recipient_address)->toBe('New address, Chattogram');
    $this->actingAs($owner)->get("/orders/{$order->id}")->assertSee($originalAddress)->assertDontSee('New address, Chattogram');
    configureSteadfast($tenant);
    Http::fake(['*' => Http::response(['status' => 200, 'consignment' => [
        'invoice' => "OB-{$tenant->id}-{$order->id}", 'tracking_code' => 'SF11',
    ]])]);
    app(OrderService::class)->dispatch($order, $owner, 'steadfast');
    Http::assertSent(fn ($request) => $request['recipient_address'] === $originalAddress);
});

test('uncertain booking blocks cancellation and duplicate requests until verified', function (string $resolution) {
    [$tenant, $owner, , $order] = setupShopForCourier();
    configureSteadfast($tenant);
    $level = DB::transactionLevel();
    $bookingLevel = null;
    Http::fake(function () use (&$bookingLevel) {
        $bookingLevel = DB::transactionLevel();

        return Http::response([], 503);
    });
    $url = "/orders/{$order->id}";
    $this->actingAs($owner)->post($url.'/dispatch', ['courier' => 'steadfast'])->assertSessionHasErrors('courier');
    $order->refresh();
    expect($bookingLevel)->toBe($level);
    expect($order->booking_token)->not->toBeNull();
    $this->post($url.'/dispatch', ['courier' => 'steadfast'])->assertSessionHasErrors('courier');
    $this->post($url.'/cancel')->assertForbidden();
    $data = ['resolution' => $resolution, 'verified' => '1', 'booking_token' => $order->booking_token,
        'tracking_code' => $resolution === 'booked' ? 'SF99' : null];
    $this->post($url.'/resolve-booking', $data)->assertSessionHasErrors('courier');
    $this->travel(6)->minutes();
    $this->get($url)->assertOk()->assertSee('Resolve booking');
    $this->post($url.'/resolve-booking', $data)->assertSessionHasNoErrors();
    expect($order->refresh()->booking_token)->toBeNull()
        ->and($order->shipment?->tracking_code)->toBe($data['tracking_code'])
        ->and($order->status)->toBe($resolution === 'booked' ? OrderStatus::Shipped : OrderStatus::Confirmed);
    Http::assertSentCount(1);
})->with(['booked', 'absent']);
