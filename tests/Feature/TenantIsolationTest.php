<?php

use App\Enums\UserRole;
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

    // Free up a slot inside Basic limit (3) by keeping Demo Boutique under limit or testing on Pro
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
