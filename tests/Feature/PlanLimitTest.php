<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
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

test('Free plan blocks the 51st order in a calendar month including cancelled orders', function () {
    $freePlan = Plan::query()->where('slug', 'free')->firstOrFail();
    $tenant = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $freePlan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'ends_on' => null,
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();
    $product = Product::factory()->create(['tenant_id' => $tenant->id, 'price' => 500, 'stock_qty' => 200]);

    // Seed 49 orders + 1 cancelled order created this month (= 50 total)
    Order::factory()->count(49)->create([
        'tenant_id' => $tenant->id,
        'created_by' => $owner->id,
        'status' => OrderStatus::Pending,
        'created_at' => now('Asia/Dhaka'),
    ]);
    Order::factory()->create([
        'tenant_id' => $tenant->id,
        'created_by' => $owner->id,
        'status' => OrderStatus::Cancelled,
        'created_at' => now('Asia/Dhaka'),
    ]);

    $response = $this->actingAs($owner)
        ->from('/orders/create')
        ->post('/orders', [
            'customer_phone' => '01712345678',
            'customer_name' => 'Fifty First',
            'customer_address' => 'House 12, Road 4, Mirpur 10, Dhaka',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'delivery_charge' => 100,
            'discount' => 0,
            'advance_paid' => 0,
        ]);

    $response->assertRedirect('/orders/create')
        ->assertSessionHasErrors('plan_limit');

    expect(Order::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count())->toBe(50);
});

test('Pro plan allows unlimited orders', function () {
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();
    $tenant = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $proPlan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'ends_on' => now('Asia/Dhaka')->addMonth()->toDateString(),
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();
    $product = Product::factory()->create(['tenant_id' => $tenant->id, 'price' => 500, 'stock_qty' => 200]);

    Order::factory()->count(60)->create([
        'tenant_id' => $tenant->id,
        'created_by' => $owner->id,
        'created_at' => now('Asia/Dhaka'),
    ]);

    $order = app(OrderService::class)->create($tenant, $owner, [
        'customer_phone' => '01712345678',
        'customer_name' => 'Pro Buyer',
        'customer_address' => 'House 12, Road 4, Mirpur 10, Dhaka',
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
    ]);

    expect($order->order_number)->toBe('OB-000001');
});

test('Basic plan caps total products at 50 while allowing higher orders, and Free caps at 15', function () {
    $freePlan = Plan::query()->where('slug', 'free')->firstOrFail();
    $basicPlan = Plan::query()->where('slug', 'basic')->firstOrFail();

    expect($freePlan->product_limit)->toBe(15)
        ->and($basicPlan->order_limit)->toBe(1000)
        ->and($basicPlan->product_limit)->toBe(50);

    $tenant = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $basicPlan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'ends_on' => now('Asia/Dhaka')->addMonth()->toDateString(),
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    Product::factory()->count(50)->create(['tenant_id' => $tenant->id]);

    $this->actingAs($owner)
        ->from('/products/create')
        ->post('/products', [
            'name' => 'Fifty First Product',
            'sku' => 'PR-051',
            'price' => 450,
            'stock_qty' => 10,
            'low_stock_threshold' => 2,
        ])
        ->assertRedirect('/products/create')
        ->assertSessionHasErrors('plan_limit');

    expect(Product::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count())->toBe(50);

    // Deleting a product frees up a slot
    $first = Product::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
    $this->actingAs($owner)->delete("/products/{$first->id}")->assertRedirect('/products');

    $this->actingAs($owner)
        ->post('/products', [
            'name' => 'Replacement Product',
            'sku' => 'PR-NEW',
            'price' => 450,
            'stock_qty' => 10,
            'low_stock_threshold' => 2,
        ])
        ->assertRedirect('/products')
        ->assertSessionHasNoErrors();
});

test('Pro plan allows unlimited products', function () {
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();
    expect($proPlan->product_limit)->toBeNull();

    $tenant = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $proPlan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'ends_on' => now('Asia/Dhaka')->addMonth()->toDateString(),
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    Product::factory()->count(60)->create(['tenant_id' => $tenant->id]);

    $this->actingAs($owner)
        ->post('/products', [
            'name' => 'Sixty First Product',
            'sku' => 'PR-061',
            'price' => 950,
            'stock_qty' => 10,
            'low_stock_threshold' => 2,
        ])
        ->assertRedirect('/products')
        ->assertSessionHasNoErrors();
});

test('order creation rechecks a stale plan after locking the shop', function () {
    $tenant = Tenant::factory()->create();
    $plan = Plan::where('slug', 'free')->firstOrFail();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $plan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();
    $item = Product::factory()->create(['tenant_id' => $tenant->id]);
    expect($tenant->currentPlan()->order_limit)->toBe(50);
    $plan->update(['order_limit' => 0]);
    expect(fn () => app(OrderService::class)->create($tenant, $owner, [
        'customer_name' => 'Buyer',
        'customer_phone' => '01712345678',
        'customer_address' => 'Mirpur, Dhaka',
        'items' => [['product_id' => $item->id, 'quantity' => 1]],
    ]))->toThrow(ValidationException::class, 'plan limit');
    expect(Order::count())->toBe(0);
});
