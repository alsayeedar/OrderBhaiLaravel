<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\OrderService;
use Database\Seeders\PlanSeeder;

beforeEach(function () {
    $this->seed(PlanSeeder::class);
});

test('dashboard metrics compute accurate numbers for a known fixture and exclude other shops', function () {
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

    $tenantA = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenantA->id,
        'plan_id' => $proPlan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'status' => 'active',
    ]);
    $ownerA = User::factory()->forTenant($tenantA, UserRole::Owner)->create();
    $lowProduct = Product::factory()->create([
        'tenant_id' => $tenantA->id,
        'name' => 'Low Stock Item',
        'price' => 1000,
        'stock_qty' => 2,
        'low_stock_threshold' => 5,
        'is_active' => true,
    ]);
    $normalProduct = Product::factory()->create([
        'tenant_id' => $tenantA->id,
        'name' => 'Normal Stock Item',
        'price' => 500,
        'stock_qty' => 20,
        'low_stock_threshold' => 5,
        'is_active' => true,
    ]);

    $service = app(OrderService::class);

    // Order 1: delivered today (1000 * 1 + 100 = 1100)
    $o1 = $service->create($tenantA, $ownerA, [
        'customer_phone' => '01711111111',
        'customer_name' => 'Buyer 1',
        'customer_address' => 'Mirpur 10, Dhaka 1216',
        'items' => [['product_id' => $normalProduct->id, 'quantity' => 2]], // 1000
        'delivery_charge' => 100,
    ]);
    $o1 = $service->transition($o1, OrderStatus::Confirmed, $ownerA);
    $o1 = $service->dispatch($o1, $ownerA, 'mock');
    $service->transition($o1, OrderStatus::Delivered, $ownerA);

    // Order 2: returned today
    $o2 = $service->create($tenantA, $ownerA, [
        'customer_phone' => '01722222222',
        'customer_name' => 'Buyer 2',
        'customer_address' => 'Banani, Dhaka 1213',
        'items' => [['product_id' => $normalProduct->id, 'quantity' => 1]],
        'delivery_charge' => 100,
    ]);
    $o2 = $service->transition($o2, OrderStatus::Confirmed, $ownerA);
    $o2 = $service->dispatch($o2, $ownerA, 'mock');
    $service->transition($o2, OrderStatus::Returned, $ownerA);

    // Shop B noise (must NOT leak into Shop A metrics)
    $tenantB = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenantB->id,
        'plan_id' => $proPlan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'status' => 'active',
    ]);
    $ownerB = User::factory()->forTenant($tenantB, UserRole::Owner)->create();
    $productB = Product::factory()->create(['tenant_id' => $tenantB->id, 'price' => 9999, 'stock_qty' => 10]);
    $oB = $service->create($tenantB, $ownerB, [
        'customer_phone' => '01899999999',
        'customer_name' => 'Shop B Buyer',
        'customer_address' => 'Uttara, Dhaka 1230',
        'items' => [['product_id' => $productB->id, 'quantity' => 1]],
    ]);
    $oB = $service->transition($oB, OrderStatus::Confirmed, $ownerB);
    $oB = $service->dispatch($oB, $ownerB, 'mock');
    $service->transition($oB, OrderStatus::Delivered, $ownerB);

    $metrics = app(DashboardService::class)->metrics($tenantA);

    expect($metrics['ordersToday'])->toBe(2)
        ->and($metrics['salesThisMonth'])->toBe(1100.0)
        ->and($metrics['pendingCod'])->toBe(1100.0)
        ->and($metrics['lowStockCount'])->toBe(1)
        ->and($metrics['deliverySuccessRate'])->toBe(50.0)
        ->and($metrics['returnRate'])->toBe(50.0)
        ->and($metrics['ordersPerDay']['counts'])->toHaveCount(14)
        ->and($metrics['ordersPerDay']['counts'][13])->toBe(2)
        ->and($metrics['topProducts'])->toHaveCount(1)
        ->and((int) $metrics['topProducts']->first()->total_qty)->toBe(2);

    $this->actingAs($ownerA)->get('/dashboard')
        ->assertOk()
        ->assertSee('Orders in the last 14 days')
        ->assertSee('Normal Stock Item')
        ->assertDontSee('Shop B Buyer');
});

test('Basic plan hides Pro reports chart and shows upgrade notice on dashboard', function () {
    $basicPlan = Plan::query()->where('slug', 'basic')->firstOrFail();
    $tenant = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $basicPlan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    $this->actingAs($owner)->get('/dashboard')
        ->assertOk()
        ->assertSee('Reports are included on the Pro plan.');
});

test('store dashboard renders role-appropriate product tour steps and trigger', function () {
    $basicPlan = Plan::query()->where('slug', 'basic')->firstOrFail();
    $tenant = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $basicPlan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();
    $staff = User::factory()->forTenant($tenant, UserRole::Staff)->create();

    $this->actingAs($owner)->get('/dashboard')
        ->assertOk()
        ->assertSee('Take a tour')
        ->assertSee('data-tour="store-kpis"', false)
        ->assertSee('Today at a glance');

    $this->actingAs($staff)->get('/dashboard')
        ->assertOk()
        ->assertSee('Take a tour')
        ->assertSee('data-tour="staff-queue"', false)
        ->assertSee('Daily fulfillment queue');

    // Operational pages register contextual tours
    $this->actingAs($owner)->get('/orders')->assertOk()->assertSee('orders-tabs');
    $this->actingAs($owner)->get('/orders/create')->assertOk()->assertSee('order-form-customer');
    $this->actingAs($owner)->get('/products')->assertOk()->assertSee('products-search');
    $this->actingAs($owner)->get('/customers')->assertOk()->assertSee('customers-search');
    $this->actingAs($owner)->get('/cod')->assertOk()->assertSee('cod-summary');
    $this->actingAs($owner)->get('/team')->assertOk()->assertSee('team-tabs');
    $this->actingAs($owner)->get('/settings')->assertOk()->assertSee('settings-tabs');
    $this->actingAs($owner)->get('/billing')->assertOk()->assertSee('billing-usage');
});
