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

    $customer = Customer::factory()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Risky Buyer',
        'phone' => '01712345678',
        'address' => 'House 9, Road 2, Mirpur 10, Dhaka',
    ]);

    Order::factory()->count(2)->create([
        'tenant_id' => $tenant->id,
        'customer_id' => $customer->id,
        'created_by' => $staff->id,
        'status' => OrderStatus::Returned,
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

test('customer risk ignores stale demo counters on all shop screens', function () {
    $tenant = Tenant::factory()->create();
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();
    $customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'returned_count' => 2]);
    $order = Order::factory()->create([
        'tenant_id' => $tenant->id,
        'customer_id' => $customer->id,
        'created_by' => $owner->id,
        'status' => OrderStatus::Confirmed,
    ]);
    $url = "/customers/{$customer->id}";
    expect($customer->fresh()->getRawOriginal('returned_count'))->toBe(2);
    $this->actingAs($owner)->get('/customers')->assertOk()
        ->assertSee(route('customers.show', $customer))->assertSee('Orders: 1 · Returns: 0')->assertDontSeeText('High risk');
    $this->get($url)->assertOk()->assertSee($customer->name)->assertSee($customer->address)
        ->assertSee($customer->phone)->assertSee('Confirmed')->assertSee(route('orders.show', $order))
        ->assertDontSeeText('High risk');
    $this->getJson('/customers/lookup?phone='.$customer->phone)->assertJsonPath('customer.returned_count', 0)
        ->assertJsonPath('customer.is_high_risk', false);
    $this->get($url.'/edit')->assertOk()->assertDontSee('This customer has returned');
    $this->get("/orders/{$order->id}")->assertOk()->assertDontSeeText('High risk');
});

test('customer history includes every status and paginates without changing the return total', function () {
    $tenant = Tenant::factory()->create();
    $staff = User::factory()->forTenant($tenant, UserRole::Staff)->create();
    $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
    $url = "/customers/{$customer->id}";
    $this->actingAs($staff)->get($url)->assertOk()->assertSee('No orders for this customer yet.');
    $data = ['tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'created_by' => $staff->id];
    $first = Order::factory()->create($data + ['status' => OrderStatus::Returned]);
    Order::factory()->count(14)->create($data);
    foreach (OrderStatus::cases() as $status) {
        Order::factory()->create($data + ['status' => $status]);
    }
    $other = Order::factory()->create(['tenant_id' => $tenant->id, 'created_by' => $staff->id,
        'customer_id' => Customer::factory()->create(['tenant_id' => $tenant->id])->id]);
    $page = $this->get($url)->assertOk()->assertSee('High risk')->assertDontSee($other->order_number)
        ->assertDontSee($first->order_number)->assertViewHas('customer', fn ($c) => $c->returned_count === 2 && $c->orders_count === 21);
    foreach (OrderStatus::cases() as $status) {
        $page->assertSee($status->label());
    }
    $this->get($url.'?page=2')->assertOk()->assertSee($first->order_number)->assertSee('High risk');
});

test('customer details reject other shops and packers', function () {
    $tenant = Tenant::factory()->create();
    $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
    $url = "/customers/{$customer->id}";
    $this->actingAs(User::factory()->forTenant($tenant, UserRole::Packer)->create())->get($url)->assertForbidden();
    $this->actingAs(User::factory()->forTenant(Tenant::factory()->create(), UserRole::Owner)->create())
        ->get($url)->assertNotFound();
});
