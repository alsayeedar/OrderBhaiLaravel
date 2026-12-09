<?php

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\PlanLimiter;
use Database\Seeders\PlanSeeder;

beforeEach(function () {
    $this->seed(PlanSeeder::class);
});

test('mock checkout upgrades plan immediately and cancels previous active subscription', function () {
    $freePlan = Plan::query()->where('slug', 'free')->firstOrFail();
    $basicPlan = Plan::query()->where('slug', 'basic')->firstOrFail();

    $tenant = Tenant::factory()->create();
    $oldSub = Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $freePlan->id,
        'starts_on' => now('Asia/Dhaka')->subDays(5)->toDateString(),
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    Order::factory()->count(50)->create([
        'tenant_id' => $tenant->id,
        'created_by' => $owner->id,
        'created_at' => now('Asia/Dhaka'),
    ]);

    expect(app(PlanLimiter::class)->canCreateOrder($tenant))->toBeFalse();

    $this->actingAs($owner)
        ->post("/billing/checkout/{$basicPlan->id}")
        ->assertRedirect('/billing');

    expect($oldSub->fresh()->status)->toBe('cancelled')
        ->and($tenant->fresh()->currentPlan()->slug)->toBe('basic')
        ->and(app(PlanLimiter::class)->canCreateOrder($tenant->fresh()))->toBeTrue();

    $newSub = Subscription::withoutGlobalScopes()
        ->where('tenant_id', $tenant->id)
        ->where('status', 'active')
        ->firstOrFail();

    expect($newSub->payment_reference)->toStartWith('MOCK-')
        ->and($newSub->ends_on)->not->toBeNull();
});

test('downgrading below current usage does not delete orders or users', function () {
    $freePlan = Plan::query()->where('slug', 'free')->firstOrFail();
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
    User::factory()->forTenant($tenant, UserRole::Staff)->create();
    $product = Product::factory()->create(['tenant_id' => $tenant->id]);
    Order::factory()->count(55)->create([
        'tenant_id' => $tenant->id,
        'created_by' => $owner->id,
        'created_at' => now('Asia/Dhaka'),
    ]);

    $this->actingAs($owner)
        ->post("/billing/checkout/{$freePlan->id}")
        ->assertRedirect('/billing');

    expect($tenant->fresh()->currentPlan()->slug)->toBe('free')
        ->and($tenant->users()->count())->toBe(2)
        ->and(Order::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count())->toBe(55)
        ->and($product->fresh())->not->toBeNull();
});

test('subscriptions:expire downgrades expired paid subscriptions to Free', function () {
    $basicPlan = Plan::query()->where('slug', 'basic')->firstOrFail();
    $tenant = Tenant::factory()->create();
    $expiredSub = Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $basicPlan->id,
        'starts_on' => now('Asia/Dhaka')->subMonths(2)->toDateString(),
        'ends_on' => now('Asia/Dhaka')->subDay()->toDateString(),
        'status' => 'active',
    ]);

    $this->artisan('subscriptions:expire')->assertSuccessful();

    expect($expiredSub->fresh()->status)->toBe('expired')
        ->and($tenant->fresh()->currentPlan()->slug)->toBe('free');
});
