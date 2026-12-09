<?php

use App\Enums\UserRole;
use App\Jobs\SyncShipmentStatus;
use App\Models\CodSettlement;
use App\Models\CourierSetting;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Tenancy\TenantContext;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('shop A owner only sees shop A team members and cannot see shop B members', function () {
    $shopAOwner = User::query()->where('email', 'owner@orderbhai.test')->firstOrFail();
    $shopBMember = User::query()->where('email', 'sadia-staff@orderbhai.test')->firstOrFail();

    $response = $this->actingAs($shopAOwner)->get('/team');

    $response->assertOk()
        ->assertSee('Nadia Rahman')
        ->assertDontSee('Rafiqul Islam')
        ->assertDontSee($shopBMember->email);
});

test('shop A owner cannot update or delete shop B team members', function () {
    $shopAOwner = User::query()->where('email', 'owner@orderbhai.test')->firstOrFail();
    $shopBMember = User::query()->where('email', 'sadia-staff@orderbhai.test')->firstOrFail();

    $this->actingAs($shopAOwner)
        ->patch("/team/{$shopBMember->id}", ['role' => UserRole::Manager->value])
        ->assertNotFound();

    expect($shopBMember->fresh()->role)->toBe(UserRole::Staff);

    $this->actingAs($shopAOwner)
        ->delete("/team/{$shopBMember->id}")
        ->assertNotFound();

    expect($shopBMember->fresh())->not->toBeNull();
});

test('forged tenant_id on team creation is ignored and scoped to the authenticated shop', function () {
    $shopAOwner = User::query()->where('email', 'owner@orderbhai.test')->firstOrFail();
    $shopA = Tenant::query()->where('slug', 'demo-boutique')->firstOrFail();
    $shopB = Tenant::query()->where('slug', 'sadia-crafts')->firstOrFail();

    $shopAOwner->tenant->users()->where('email', 'packer@orderbhai.test')->delete();
    $shopAOwner->tenant->users()->where('email', 'staff@orderbhai.test')->delete();

    $this->actingAs($shopAOwner)
        ->post('/team', [
            'tenant_id' => $shopB->id,
            'name' => 'Scoped Member',
            'email' => 'scoped@orderbhai.test',
            'role' => UserRole::Staff->value,
            'password' => 'password123',
        ])
        ->assertRedirect('/team');

    $created = User::query()->where('email', 'scoped@orderbhai.test')->firstOrFail();
    expect($created->tenant_id)->toBe($shopA->id);
});

test('subscription queries are scoped by TenantContext', function () {
    $shopA = Tenant::query()->where('slug', 'demo-boutique')->firstOrFail();
    $shopB = Tenant::query()->where('slug', 'sadia-crafts')->firstOrFail();

    $ctx = app(TenantContext::class);
    $ctx->set($shopA->id);

    $subscriptions = Subscription::query()->get();
    expect($subscriptions)->toHaveCount(1)
        ->and($subscriptions->first()->tenant_id)->toBe($shopA->id);

    $fromShopB = Subscription::query()->where('tenant_id', $shopB->id)->first();
    expect($fromShopB)->toBeNull();

    $ctx->clear();
});

test('shop A cannot list, view, edit, update, or delete shop B products, customers, or orders', function () {
    $shopAOwner = User::query()->where('email', 'owner@orderbhai.test')->firstOrFail();
    $shopB = Tenant::query()->where('slug', 'sadia-crafts')->firstOrFail();

    $shopBProduct = Product::withoutGlobalScopes()->where('tenant_id', $shopB->id)->firstOrFail();
    $shopBCustomer = Customer::withoutGlobalScopes()->where('tenant_id', $shopB->id)->firstOrFail();
    $shopBOrder = Order::withoutGlobalScopes()->where('tenant_id', $shopB->id)->firstOrFail();

    // Lists exclude shop B data
    $this->actingAs($shopAOwner)->get('/products')
        ->assertOk()
        ->assertDontSee($shopBProduct->name);

    $this->actingAs($shopAOwner)->get('/customers')
        ->assertOk()
        ->assertDontSee($shopBCustomer->phone);

    $this->actingAs($shopAOwner)->get('/orders')
        ->assertOk()
        ->assertDontSee($shopBCustomer->name);

    // Lookup excludes shop B customer
    $this->actingAs($shopAOwner)
        ->getJson('/customers/lookup?phone='.$shopBCustomer->phone)
        ->assertOk()
        ->assertJson(['found' => false]);

    // Route model binding returns 404 for shop B IDs
    $this->actingAs($shopAOwner)->get("/products/{$shopBProduct->id}/edit")->assertNotFound();
    $this->actingAs($shopAOwner)->put("/products/{$shopBProduct->id}", [
        'name' => 'Hacked',
        'sku' => 'HACK-1',
        'price' => 10,
        'stock_qty' => 1,
        'low_stock_threshold' => 1,
    ])->assertNotFound();
    $this->actingAs($shopAOwner)->delete("/products/{$shopBProduct->id}")->assertNotFound();

    $this->actingAs($shopAOwner)->get("/customers/{$shopBCustomer->id}/edit")->assertNotFound();
    $this->actingAs($shopAOwner)->put("/customers/{$shopBCustomer->id}", [
        'name' => 'Hacked',
        'phone' => '01799999999',
        'address' => 'Hacked address 12345',
    ])->assertNotFound();

    $this->actingAs($shopAOwner)->get("/orders/{$shopBOrder->id}")->assertNotFound();
    $this->actingAs($shopAOwner)->get("/orders/{$shopBOrder->id}/edit")->assertNotFound();
    $this->actingAs($shopAOwner)->post("/orders/{$shopBOrder->id}/confirm")->assertNotFound();
    $this->actingAs($shopAOwner)->post("/orders/{$shopBOrder->id}/cancel")->assertNotFound();
    $this->actingAs($shopAOwner)->post("/orders/{$shopBOrder->id}/mark-packed")->assertNotFound();
    $this->actingAs($shopAOwner)->post("/orders/{$shopBOrder->id}/dispatch")->assertNotFound();
    $this->actingAs($shopAOwner)->post("/orders/{$shopBOrder->id}/mark-delivered")->assertNotFound();
    $this->actingAs($shopAOwner)->post("/orders/{$shopBOrder->id}/mark-returned")->assertNotFound();
    $this->actingAs($shopAOwner)->post("/orders/{$shopBOrder->id}/simulate", ['outcome' => 'delivered'])->assertNotFound();
});

test('shipments and courier settings are isolated by tenant and sync job enforces tenant context', function () {
    $shopA = Tenant::query()->where('slug', 'demo-boutique')->firstOrFail();
    $shopB = Tenant::query()->where('slug', 'sadia-crafts')->firstOrFail();

    CourierSetting::withoutGlobalScopes()->create([
        'tenant_id' => $shopB->id,
        'courier' => 'steadfast',
        'api_key' => 'shop-b-secret-key',
        'secret_key' => 'shop-b-secret-val',
        'is_active' => false,
    ]);

    $ctx = app(TenantContext::class);
    $ctx->set($shopA->id);

    expect(CourierSetting::query()->where('tenant_id', $shopB->id)->exists())->toBeFalse()
        ->and(Shipment::query()->where('tenant_id', $shopB->id)->exists())->toBeFalse();

    // Running SyncShipmentStatus with shop A's tenantId on shop B's shipmentId must not touch shop B's shipment
    $shopBShipment = Shipment::withoutGlobalScopes()->where('tenant_id', $shopB->id)->firstOrFail();
    $shopBShipment->update(['courier_response' => ['simulated' => 'delivered']]);

    $ctx->clear();

    SyncShipmentStatus::dispatchSync($shopBShipment->id, $shopA->id);

    expect($shopBShipment->fresh()->order->status->value)->toBe('shipped');
});

test('shop A cannot view or record payments on shop B COD settlements', function () {
    $shopAOwner = User::query()->where('email', 'owner@orderbhai.test')->firstOrFail();
    $shopB = Tenant::query()->where('slug', 'sadia-crafts')->firstOrFail();
    $shopBShipment = Shipment::withoutGlobalScopes()->where('tenant_id', $shopB->id)->firstOrFail();

    $shopBSettlement = CodSettlement::withoutGlobalScopes()->create([
        'tenant_id' => $shopB->id,
        'shipment_id' => $shopBShipment->id,
        'expected_amount' => 1600,
        'courier_fee' => 0,
        'received_amount' => 0,
        'status' => 'pending',
    ]);

    $this->actingAs($shopAOwner)->get('/cod')
        ->assertOk()
        ->assertDontSee($shopBShipment->tracking_code);

    $this->actingAs($shopAOwner)
        ->post("/cod/{$shopBSettlement->id}/receive", [
            'received_amount' => 1600,
            'courier_fee' => 0,
            'settled_on' => now('Asia/Dhaka')->toDateString(),
        ])
        ->assertNotFound();
});
