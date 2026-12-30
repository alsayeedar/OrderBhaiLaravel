<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PlanSeeder;

test('landing page loads active plans from the database and reflects plan updates', function () {
    $this->seed(PlanSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('OrderBhai')
        ->assertSee('aria-controls="mobile-navigation"', false)
        ->assertSee('aria-label="Back to top"', false)
        ->assertSee('href="#plans"', false)
        ->assertSee('Keeping every order, parcel and payment under control')
        ->assertSee('Public storefront link')
        ->assertSee('৳499')
        ->assertSee('৳999');

    $basic = Plan::query()->where('slug', 'basic')->firstOrFail();
    $basic->update(['price_bdt' => 599]);

    $this->get('/')->assertOk()->assertSee('৳599');
});

test('language switcher stores locale in session and renders Bangla landing copy', function () {
    $this->seed(PlanSeeder::class);

    $this->from('/')
        ->post('/locale', ['locale' => 'bn'])
        ->assertRedirect('/');

    $this->get('/')
        ->assertOk()
        ->assertSee('মেনু')
        ->assertSee('aria-label="উপরে ফিরুন"', false)
        ->assertSee('প্রতিটি অর্ডার, পার্সেল ও পেমেন্ট রাখুন আপনার নিয়ন্ত্রণে');
});

test('registering with a paid ?plan= preselects it and redirects to checkout', function () {
    $this->seed(PlanSeeder::class);
    $pro = Plan::query()->where('slug', 'pro')->firstOrFail();

    $this->get('/register?plan=pro')
        ->assertOk()
        ->assertSee('Selected plan: Pro');

    $response = $this->post('/register', [
        'shop_name' => 'Sylhet Silks',
        'name' => 'Farida Begum',
        'phone' => '01712345679',
        'email' => 'farida@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'plan' => 'pro',
    ]);

    $response->assertRedirect(route('billing.checkout', $pro, false));
});

test('printable invoice and packing slip render cleanly and are tenant-scoped', function () {
    $this->seed(DatabaseSeeder::class);

    $ownerA = User::query()->where('email', 'owner@orderbhai.test')->firstOrFail();
    $shopAOrder = Order::withoutGlobalScopes()
        ->where('tenant_id', $ownerA->tenant_id)
        ->where('status', OrderStatus::Delivered->value)
        ->firstOrFail();

    $shopB = Tenant::query()->where('slug', 'sadia-crafts')->firstOrFail();
    $shopBOrder = Order::withoutGlobalScopes()->where('tenant_id', $shopB->id)->firstOrFail();

    $this->actingAs($ownerA)->get("/orders/{$shopAOrder->id}/invoice")
        ->assertOk()
        ->assertSee($shopAOrder->order_number)
        ->assertSee('Amount to collect (COD)');

    $this->actingAs($ownerA)->get("/orders/{$shopAOrder->id}/packing-slip")
        ->assertOk()
        ->assertSee($shopAOrder->order_number)
        ->assertSee('Packing slip')
        ->assertDontSee('Unit price');

    // Cross-tenant print returns 404
    $this->actingAs($ownerA)->get("/orders/{$shopBOrder->id}/invoice")->assertNotFound();
    $this->actingAs($ownerA)->get("/orders/{$shopBOrder->id}/packing-slip")->assertNotFound();
});

test('demo login respects DEMO_MODE config', function () {
    $this->seed(DatabaseSeeder::class);

    config(['orderbhai.demo_mode' => false]);
    $this->post('/demo-login')->assertNotFound();

    config(['orderbhai.demo_mode' => true]);
    $this->post('/demo-login')->assertRedirect('/dashboard');
    $this->assertAuthenticated();
});

test('all pages render unique titles and include the OrderBhai favicon', function () {
    $this->seed(DatabaseSeeder::class);

    $this->get('/login')
        ->assertOk()
        ->assertSee('<title>Log in — OrderBhai</title>', false)
        ->assertSee('favicon.svg', false);

    $owner = User::query()->where('email', 'owner@orderbhai.test')->firstOrFail();

    $this->actingAs($owner)->get('/dashboard')
        ->assertOk()
        ->assertSee('<title>Dashboard — OrderBhai</title>', false)
        ->assertSee('favicon.svg', false);

    $this->actingAs($owner)->get('/orders')
        ->assertOk()
        ->assertSee('<title>Orders — OrderBhai</title>', false)
        ->assertSee('favicon.svg', false);
});
