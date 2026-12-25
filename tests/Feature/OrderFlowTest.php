<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\PlanSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(PlanSeeder::class);
});

function createShopOwner(string $planSlug = 'basic'): array
{
    $plan = Plan::query()->where('slug', $planSlug)->firstOrFail();
    $tenant = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $plan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'ends_on' => null,
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    return [$tenant, $owner];
}

test('order totals are computed accurately from product prices, delivery, discount, and advance', function () {
    [$tenant, $owner] = createShopOwner();

    $p1 = Product::factory()->create(['tenant_id' => $tenant->id, 'price' => 1200, 'stock_qty' => 10]);
    $p2 = Product::factory()->create(['tenant_id' => $tenant->id, 'price' => 350.50, 'stock_qty' => 10]);

    $this->actingAs($owner)->post('/orders', [
        'customer_phone' => '+88 01712-345678',
        'customer_name' => 'Rahima Akter',
        'customer_address' => 'House 12, Road 4, Mirpur 10, Dhaka',
        'items' => [
            ['product_id' => $p1->id, 'quantity' => 2], // 2400
            ['product_id' => $p2->id, 'quantity' => 2], // 701
        ],
        'delivery_charge' => 100,
        'discount' => 50,
        'advance_paid' => 500,
    ])->assertRedirect();

    $order = $tenant->orders()->firstOrFail();

    expect($order->subtotal)->toBe('3101.00')
        ->and($order->delivery_charge)->toBe('100.00')
        ->and($order->discount)->toBe('50.00')
        ->and($order->total_amount)->toBe('3151.00')
        ->and($order->advance_paid)->toBe('500.00')
        ->and($order->cod_amount)->toBe('2651.00')
        ->and($order->status)->toBe(OrderStatus::Pending);
});

test('order numbers are sequential per shop and independent between shops', function () {
    [$tenantA, $ownerA] = createShopOwner();
    [$tenantB, $ownerB] = createShopOwner();

    $productA = Product::factory()->create(['tenant_id' => $tenantA->id, 'price' => 500, 'stock_qty' => 10]);
    $productB = Product::factory()->create(['tenant_id' => $tenantB->id, 'price' => 500, 'stock_qty' => 10]);

    $service = app(OrderService::class);

    $a1 = $service->create($tenantA, $ownerA, [
        'customer_phone' => '01711111111',
        'customer_name' => 'Customer A1',
        'customer_address' => 'Mirpur 10, Dhaka 1216',
        'items' => [['product_id' => $productA->id, 'quantity' => 1]],
    ]);
    $b1 = $service->create($tenantB, $ownerB, [
        'customer_phone' => '01722222222',
        'customer_name' => 'Customer B1',
        'customer_address' => 'Dhanmondi 27, Dhaka',
        'items' => [['product_id' => $productB->id, 'quantity' => 1]],
    ]);
    $a2 = $service->create($tenantA, $ownerA, [
        'customer_phone' => '01711111111',
        'customer_name' => 'Customer A1',
        'customer_address' => 'Mirpur 10, Dhaka 1216',
        'items' => [['product_id' => $productA->id, 'quantity' => 1]],
    ]);

    expect($a1->order_number)->toBe('OB-000001')
        ->and($a2->order_number)->toBe('OB-000002')
        ->and($b1->order_number)->toBe('OB-000001');
});

test('confirming deducts stock and insufficient stock blocks with product list', function () {
    [$tenant, $owner] = createShopOwner();

    $product = Product::factory()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Jamdani Saree',
        'price' => 2000,
        'stock_qty' => 2,
    ]);

    $service = app(OrderService::class);
    $orderOk = $service->create($tenant, $owner, [
        'customer_phone' => '01711111111',
        'customer_name' => 'Buyer 1',
        'customer_address' => 'Mirpur 10, Dhaka 1216',
        'items' => [['product_id' => $product->id, 'quantity' => 2]],
    ]);
    $orderTooMuch = $service->create($tenant, $owner, [
        'customer_phone' => '01722222222',
        'customer_name' => 'Buyer 2',
        'customer_address' => 'Uttara Sector 7, Dhaka',
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
    ]);

    // Pending does not deduct stock
    expect($product->fresh()->stock_qty)->toBe(2);

    $service->transition($orderOk, OrderStatus::Confirmed, $owner, 'Confirmed');
    expect($product->fresh()->stock_qty)->toBe(0);

    // Second order cannot confirm because stock is now 0
    $this->actingAs($owner)
        ->from("/orders/{$orderTooMuch->id}")
        ->post("/orders/{$orderTooMuch->id}/confirm")
        ->assertSessionHasErrors('stock');

    expect($orderTooMuch->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($product->fresh()->stock_qty)->toBe(0);
});

test('cancelling a confirmed order restores stock while cancelling pending does not change stock', function () {
    [$tenant, $owner] = createShopOwner();
    $product = Product::factory()->create(['tenant_id' => $tenant->id, 'stock_qty' => 10]);

    $service = app(OrderService::class);

    $pendingOrder = $service->create($tenant, $owner, [
        'customer_phone' => '01711111111',
        'customer_name' => 'Pending Buyer',
        'customer_address' => 'Mirpur 10, Dhaka 1216',
        'items' => [['product_id' => $product->id, 'quantity' => 3]],
    ]);
    $service->transition($pendingOrder, OrderStatus::Cancelled, $owner);
    expect($product->fresh()->stock_qty)->toBe(10);

    $confirmedOrder = $service->create($tenant, $owner, [
        'customer_phone' => '01722222222',
        'customer_name' => 'Confirmed Buyer',
        'customer_address' => 'Dhanmondi 8, Dhaka',
        'items' => [['product_id' => $product->id, 'quantity' => 4]],
    ]);
    $service->transition($confirmedOrder, OrderStatus::Confirmed, $owner);
    expect($product->fresh()->stock_qty)->toBe(6);

    $service->transition($confirmedOrder, OrderStatus::Cancelled, $owner);
    expect($product->fresh()->stock_qty)->toBe(10);
});

test('invalid order status transitions are rejected and history is recorded', function () {
    [$tenant, $owner] = createShopOwner();
    $product = Product::factory()->create(['tenant_id' => $tenant->id, 'stock_qty' => 10]);
    $service = app(OrderService::class);

    $order = $service->create($tenant, $owner, [
        'customer_phone' => '01711111111',
        'customer_name' => 'Buyer',
        'customer_address' => 'Mirpur 10, Dhaka 1216',
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
    ]);

    expect(fn () => $service->transition($order, OrderStatus::Delivered, $owner))
        ->toThrow(ValidationException::class);

    $service->transition($order, OrderStatus::Confirmed, $owner, 'Confirmed by owner');

    expect(fn () => $service->transition($order, OrderStatus::Shipped, $owner))
        ->toThrow(ValidationException::class);
    expect($order->fresh()->statusHistories()->count())->toBe(2);
});

test('pending orders can be edited and confirmed orders cannot be edited', function () {
    [$tenant, $owner] = createShopOwner();
    $product = Product::factory()->create(['tenant_id' => $tenant->id, 'price' => 500, 'stock_qty' => 10]);
    $service = app(OrderService::class);

    $order = $service->create($tenant, $owner, [
        'customer_phone' => '01711111111',
        'customer_name' => 'Buyer',
        'customer_address' => 'Mirpur 10, Dhaka 1216',
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
        'delivery_charge' => 100,
    ]);

    $this->actingAs($owner)->put("/orders/{$order->id}", [
        'customer_phone' => '01711111111',
        'customer_name' => 'Buyer Updated',
        'customer_address' => 'Mirpur 11, Dhaka 1216',
        'items' => [['product_id' => $product->id, 'quantity' => 3]],
        'delivery_charge' => 120,
        'discount' => 20,
        'advance_paid' => 100,
    ])->assertRedirect("/orders/{$order->id}");

    expect($order->fresh()->total_amount)->toBe('1600.00')
        ->and($order->fresh()->recipient_name)->toBe('Buyer Updated')
        ->and($order->fresh()->recipient_address)->toBe('Mirpur 11, Dhaka 1216')
        ->and($order->fresh()->cod_amount)->toBe('1500.00');

    $service->transition($order, OrderStatus::Confirmed, $owner);

    $this->actingAs($owner)->get("/orders/{$order->id}/edit")->assertForbidden();
    $this->actingAs($owner)->put("/orders/{$order->id}", [
        'customer_phone' => '01711111111',
        'customer_name' => 'Buyer Hacked',
        'customer_address' => 'Mirpur 11, Dhaka 1216',
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
        'delivery_charge' => 0,
        'discount' => 0,
        'advance_paid' => 0,
    ])->assertForbidden();
});

test('order create page renders searchable product picker with active shop products', function () {
    [$tenant, $owner] = createShopOwner();

    Product::factory()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Muslin Panjabi White',
        'sku' => 'MP-101',
        'price' => 1650,
        'stock_qty' => 8,
        'is_active' => true,
    ]);

    Product::factory()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Archived Item',
        'sku' => 'ARC-999',
        'is_active' => false,
    ]);

    $response = $this->actingAs($owner)->get('/orders/create')
        ->assertOk()
        ->assertSee('Search by product name or SKU...')
        ->assertSee('Muslin Panjabi White')
        ->assertSee('MP-101')
        ->assertDontSee('Archived Item');

    $html = $response->getContent();
    $orderFormScriptPos = strpos($html, 'function orderForm(config)');
    $orderFormClosePos = strpos($html, '</script>', (int) $orderFormScriptPos);
    $tourPos = strpos($html, 'orderbhaiProductTour(');

    expect($orderFormScriptPos)->not->toBeFalse()
        ->and($orderFormClosePos)->not->toBeFalse()
        ->and($tourPos)->not->toBeFalse()
        ->and($orderFormClosePos)->toBeLessThan($tourPos);
});
