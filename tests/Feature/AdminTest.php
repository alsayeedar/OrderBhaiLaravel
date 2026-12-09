<?php

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Subscription;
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
        ->post("/admin/tenants/{$tenant->id}/plan", ['plan_id' => $proPlan->id])
        ->assertRedirect("/admin/tenants/{$tenant->id}");

    expect($tenant->fresh()->currentPlan()->slug)->toBe('pro');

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
});
