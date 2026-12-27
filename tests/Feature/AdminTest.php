<?php

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('super admin can view platform metrics, list shops, change plan, suspend, and reactivate', function () {
    $admin = User::query()->where('email', 'admin@orderbhai.test')->firstOrFail();
    $tenant = Tenant::query()->where('slug', 'demo-boutique')->firstOrFail();
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertSee('Platform Admin')
        ->assertSee('Active subscriptions by plan');

    $this->actingAs($admin)->get('/admin/tenants')
        ->assertOk()
        ->assertSee('Demo Boutique')
        ->assertSee('Sadia Crafts');

    $this->actingAs($admin)
        ->post("/admin/tenants/{$tenant->id}/plan", ['plan_id' => $proPlan->id, 'duration_days' => 45])
        ->assertRedirect("/admin/tenants/{$tenant->id}");

    expect($tenant->fresh()->currentPlan()->slug)->toBe('pro')
        ->and($tenant->fresh()->currentSubscription->ends_on->toDateString())->toBe(today('Asia/Dhaka')->addDays(44)->toDateString());
    $this->post("/admin/tenants/{$tenant->id}/plan", ['plan_id' => $proPlan->id, 'duration_days' => 0])
        ->assertSessionHasErrors('duration_days');

    $this->actingAs($admin)
        ->post("/admin/tenants/{$tenant->id}/suspend")
        ->assertRedirect("/admin/tenants/{$tenant->id}");

    expect($tenant->fresh()->status)->toBe('suspended');

    $this->actingAs($admin)
        ->post("/admin/tenants/{$tenant->id}/reactivate")
        ->assertRedirect("/admin/tenants/{$tenant->id}");

    expect($tenant->fresh()->status)->toBe('active');
});

test('regular shop users cannot access any super admin routes', function () {
    $owner = User::query()->where('email', 'owner@orderbhai.test')->firstOrFail();
    $tenant = Tenant::query()->where('slug', 'demo-boutique')->firstOrFail();
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

    $this->actingAs($owner)->get('/admin')->assertForbidden();
    $this->actingAs($owner)->get('/admin/tenants')->assertForbidden();
    $this->actingAs($owner)->get("/admin/tenants/{$tenant->id}")->assertForbidden();
    $this->actingAs($owner)->post("/admin/tenants/{$tenant->id}/suspend")->assertForbidden();
    $this->actingAs($owner)->post("/admin/tenants/{$tenant->id}/plan", ['plan_id' => $proPlan->id])->assertForbidden();
    $this->actingAs($owner)->get('/admin/plans')->assertForbidden();
    $this->actingAs($owner)->post('/admin/plans', [])->assertForbidden();
    $this->actingAs($owner)->get('/admin/subscriptions')->assertForbidden();
    $this->actingAs($owner)->post('/admin/subscriptions/expire')->assertForbidden();
    $this->actingAs($owner)->get('/admin/users')->assertForbidden();
    $this->actingAs($owner)->get('/admin/system')->assertForbidden();
    $this->actingAs($owner)->post('/admin/system/sync-shipments')->assertForbidden();
});

test('super admin can manage plans, view subscriptions, search users, and monitor system', function () {
    $admin = User::query()->where('email', 'admin@orderbhai.test')->firstOrFail();

    // 1. Plans: list, create, update, toggle
    $this->actingAs($admin)->get('/admin/plans')
        ->assertOk()
        ->assertSee('Free')
        ->assertSee('Basic')
        ->assertSee('Pro');

    $this->actingAs($admin)->post('/admin/plans', [
        'name' => 'Scale',
        'slug' => 'scale',
        'price_bdt' => 1999,
        'order_limit' => null,
        'user_limit' => 25,
        'feature_courier' => '1',
        'feature_reports' => '1',
        'is_active' => '1',
    ])->assertRedirect('/admin/plans');

    $scale = Plan::query()->where('slug', 'scale')->firstOrFail();
    expect($scale->price_bdt)->toBe('1999.00')
        ->and($scale->hasFeature('courier'))->toBeTrue()
        ->and($scale->hasFeature('reports'))->toBeTrue();

    $this->actingAs($admin)->put("/admin/plans/{$scale->id}", [
        'name' => 'Scale Plus',
        'price_bdt' => 2499,
        'order_limit' => 5000,
        'product_limit' => 250,
        'user_limit' => 30,
        'feature_courier' => '1',
        'feature_reports' => '1',
        'is_active' => '1',
    ])->assertRedirect('/admin/plans');

    expect($scale->fresh()->name)->toBe('Scale Plus')
        ->and($scale->fresh()->order_limit)->toBe(5000)
        ->and($scale->fresh()->product_limit)->toBe(250);

    $this->actingAs($admin)->patch("/admin/plans/{$scale->id}/toggle")->assertRedirect('/admin/plans');
    expect($scale->fresh()->is_active)->toBeFalse();

    // Free plan cannot be deactivated
    $free = Plan::query()->where('slug', 'free')->firstOrFail();
    $this->actingAs($admin)->patch("/admin/plans/{$free->id}/toggle")->assertRedirect('/admin/plans');
    expect($free->fresh()->is_active)->toBeTrue();

    // 2. Subscriptions ledger & expiry trigger
    $this->actingAs($admin)->get('/admin/subscriptions')
        ->assertOk()
        ->assertSee('Demo Boutique')
        ->assertSee('MOCK-DEMO01');

    $this->actingAs($admin)->post('/admin/subscriptions/expire')
        ->assertRedirect('/admin/subscriptions');

    // 3. Platform users directory
    $this->actingAs($admin)->get('/admin/users?search=owner@orderbhai.test')
        ->assertOk()
        ->assertSee('Nadia Rahman')
        ->assertDontSee('admin@orderbhai.test');

    $this->actingAs($admin)->get('/admin/users?search=admin@orderbhai.test')
        ->assertOk()
        ->assertSee('No users match this filter.');

    // 4. System & sync monitor
    $this->actingAs($admin)->get('/admin/system')
        ->assertOk()
        ->assertSee('shipments:sync')
        ->assertSee('subscriptions:expire');

    $this->actingAs($admin)->post('/admin/system/sync-shipments')
        ->assertRedirect('/admin/system');

    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertSee('Take a tour')
        ->assertSee('data-tour="admin-kpis"', false)
        ->assertSee('Platform health metrics');

    $this->actingAs($admin)->get('/admin/tenants')->assertOk()->assertSee('admin-tenants-filters');
    $this->actingAs($admin)->get('/admin/plans')->assertOk()->assertSee('admin-plans-tabs');
    $this->actingAs($admin)->get('/admin/subscriptions')->assertOk()->assertSee('admin-subs-kpis');
    $this->actingAs($admin)->get('/admin/payments')->assertOk()->assertSee('admin-payments-kpis');
    $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee('admin-users-kpis');
    $this->actingAs($admin)->get('/admin/system')->assertOk()->assertSee('admin-system-kpis');
});
