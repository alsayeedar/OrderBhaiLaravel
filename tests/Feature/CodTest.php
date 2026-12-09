<?php

use App\Enums\OrderStatus;
use App\Enums\SettlementStatus;
use App\Enums\UserRole;
use App\Models\CodSettlement;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\PlanSeeder;

beforeEach(function () {
    $this->seed(PlanSeeder::class);
});

function createCodShop(): array
{
    $plan = Plan::query()->where('slug', 'basic')->firstOrFail();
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
        'price' => 1000,
        'stock_qty' => 20,
    ]);

    return [$tenant, $owner, $product];
}

test('delivering a COD order creates a pending settlement while prepaid and returned orders create none', function () {
    [$tenant, $owner, $product] = createCodShop();
    $service = app(OrderService::class);

    // 1. COD order -> delivered
    $codOrder = $service->create($tenant, $owner, [
        'customer_phone' => '01711111111',
        'customer_name' => 'COD Buyer',
        'customer_address' => 'Mirpur 10, Dhaka 1216',
        'items' => [['product_id' => $product->id, 'quantity' => 2]], // 2000
        'delivery_charge' => 100,
        'advance_paid' => 300, // COD = 1800
    ]);
    $codOrder = $service->transition($codOrder, OrderStatus::Confirmed, $owner);
    $codOrder = $service->dispatch($codOrder, $owner, 'mock');
    $codOrder = $service->transition($codOrder, OrderStatus::Delivered, $owner);

    $settlement = CodSettlement::withoutGlobalScopes()->where('shipment_id', $codOrder->shipment->id)->first();
    expect($settlement)->not->toBeNull()
        ->and($settlement->expected_amount)->toBe('1800.00')
        ->and($settlement->status)->toBe(SettlementStatus::Pending);

    // 2. Prepaid order -> delivered (cod_amount = 0)
    $prepaidOrder = $service->create($tenant, $owner, [
        'customer_phone' => '01722222222',
        'customer_name' => 'Prepaid Buyer',
        'customer_address' => 'Banani, Dhaka 1213',
        'items' => [['product_id' => $product->id, 'quantity' => 1]], // 1000
        'delivery_charge' => 100,
        'advance_paid' => 1100, // COD = 0
    ]);
    $prepaidOrder = $service->transition($prepaidOrder, OrderStatus::Confirmed, $owner);
    $prepaidOrder = $service->dispatch($prepaidOrder, $owner, 'mock');
    $prepaidOrder = $service->transition($prepaidOrder, OrderStatus::Delivered, $owner);

    expect(CodSettlement::withoutGlobalScopes()->where('shipment_id', $prepaidOrder->shipment->id)->exists())->toBeFalse();

    // 3. Returned order -> no settlement
    $returnedOrder = $service->create($tenant, $owner, [
        'customer_phone' => '01733333333',
        'customer_name' => 'Return Buyer',
        'customer_address' => 'Dhanmondi, Dhaka 1205',
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
        'delivery_charge' => 100,
    ]);
    $returnedOrder = $service->transition($returnedOrder, OrderStatus::Confirmed, $owner);
    $returnedOrder = $service->dispatch($returnedOrder, $owner, 'mock');
    $returnedOrder = $service->transition($returnedOrder, OrderStatus::Returned, $owner);

    expect(CodSettlement::withoutGlobalScopes()->where('shipment_id', $returnedOrder->shipment->id)->exists())->toBeFalse();
});

test('recording COD payment sets settled, short, or excess status accounting for courier fee', function () {
    [$tenant, $owner, $product] = createCodShop();
    $service = app(OrderService::class);

    $order = $service->create($tenant, $owner, [
        'customer_phone' => '01711111111',
        'customer_name' => 'COD Buyer',
        'customer_address' => 'Mirpur 10, Dhaka 1216',
        'items' => [['product_id' => $product->id, 'quantity' => 2]], // 2000
        'delivery_charge' => 100, // expected = 2100
    ]);
    $order = $service->transition($order, OrderStatus::Confirmed, $owner);
    $order = $service->dispatch($order, $owner, 'mock');
    $order = $service->transition($order, OrderStatus::Delivered, $owner);
    $settlement = $order->shipment->codSettlement;

    // Exact match after fee (2100 - 100 = 2000) -> settled
    $this->actingAs($owner)
        ->post("/cod/{$settlement->id}/receive", [
            'received_amount' => 2000,
            'courier_fee' => 100,
            'settled_on' => now('Asia/Dhaka')->toDateString(),
            'note' => 'Exact',
        ])
        ->assertRedirect('/cod');

    expect($settlement->fresh()->status)->toBe(SettlementStatus::Settled);

    // Short (received 1900 vs net expected 2000) -> short
    $this->actingAs($owner)
        ->post("/cod/{$settlement->id}/receive", [
            'received_amount' => 1900,
            'courier_fee' => 100,
            'settled_on' => now('Asia/Dhaka')->toDateString(),
        ])
        ->assertRedirect('/cod');

    expect($settlement->fresh()->status)->toBe(SettlementStatus::Short)
        ->and($settlement->fresh()->difference())->toBe('-100.00');

    // Excess (received 2050 vs net expected 2000) -> excess
    $this->actingAs($owner)
        ->post("/cod/{$settlement->id}/receive", [
            'received_amount' => 2050,
            'courier_fee' => 100,
            'settled_on' => now('Asia/Dhaka')->toDateString(),
        ])
        ->assertRedirect('/cod');

    expect($settlement->fresh()->status)->toBe(SettlementStatus::Excess)
        ->and($settlement->fresh()->difference())->toBe('50.00');
});

test('staff and packer cannot access COD reconciliation', function () {
    [$tenant] = createCodShop();
    $staff = User::factory()->forTenant($tenant, UserRole::Staff)->create();
    $packer = User::factory()->forTenant($tenant, UserRole::Packer)->create();

    $this->actingAs($staff)->get('/cod')->assertForbidden();
    $this->actingAs($packer)->get('/cod')->assertForbidden();
});
