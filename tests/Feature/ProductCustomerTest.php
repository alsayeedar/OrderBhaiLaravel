<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PlanSeeder;

beforeEach(function () {
    $this->seed(PlanSeeder::class);
});

test('role permissions enforce product, customer, and order access', function () {
    $plan = Plan::query()->where('slug', 'basic')->firstOrFail();
    $tenant = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $plan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'status' => 'active',
    ]);

    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();
    $staff = User::factory()->forTenant($tenant, UserRole::Staff)->create();
    $packer = User::factory()->forTenant($tenant, UserRole::Packer)->create();

    $product = Product::factory()->create(['tenant_id' => $tenant->id]);
    $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
    $confirmedOrder = Order::factory()->create([
        'tenant_id' => $tenant->id,
        'customer_id' => $customer->id,
        'created_by' => $owner->id,
        'status' => OrderStatus::Confirmed,
    ]);

    // Staff & packer can view products, but cannot create/edit
    $this->actingAs($staff)->get('/products')->assertOk();
    $this->actingAs($packer)->get('/products')->assertOk();
    $this->actingAs($staff)->get('/products/create')->assertForbidden();
    $this->actingAs($packer)->get("/products/{$product->id}/edit")->assertForbidden();

    // Staff can access customers, packer cannot
    $this->actingAs($staff)->get('/customers')->assertOk();
    $this->actingAs($packer)->get('/customers')->assertForbidden();
    $this->actingAs($packer)->get('/customers/lookup?phone=01712345678')->assertForbidden();

    // Packer cannot create orders, but can view and mark confirmed orders packed
    $this->actingAs($packer)->get('/orders/create')->assertForbidden();
    $this->actingAs($packer)->get("/orders/{$confirmedOrder->id}")->assertOk();
    $this->actingAs($packer)->post("/orders/{$confirmedOrder->id}/mark-packed")->assertRedirect();
    expect($confirmedOrder->fresh()->packed_at)->not->toBeNull();
});

test('customer lookup normalizes phone and reports high return risk', function () {
    $tenant = Tenant::factory()->create();
    $staff = User::factory()->forTenant($tenant, UserRole::Staff)->create();

    Customer::factory()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Risky Buyer',
        'phone' => '01712345678',
        'address' => 'House 9, Road 2, Mirpur 10, Dhaka',
        'returned_count' => 2,
    ]);

    $this->actingAs($staff)
        ->getJson('/customers/lookup?phone=%2B88%2001712-345678')
        ->assertOk()
        ->assertJson([
            'found' => true,
            'customer' => [
                'name' => 'Risky Buyer',
                'phone' => '01712345678',
                'returned_count' => 2,
                'is_high_risk' => true,
            ],
        ]);
});
