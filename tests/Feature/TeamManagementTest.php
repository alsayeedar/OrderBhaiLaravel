<?php

use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PlanSeeder;

beforeEach(function () {
    $this->seed(PlanSeeder::class);
});

test('adding a second user on the Free plan fails with a clear message', function () {
    $freePlan = Plan::query()->where('slug', 'free')->firstOrFail();
    $tenant = Tenant::factory()->create();
    Subscription::factory()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $freePlan->id,
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    $response = $this->actingAs($owner)
        ->from('/team')
        ->post('/team', [
            'name' => 'Second User',
            'email' => 'second@example.com',
            'role' => UserRole::Staff->value,
            'password' => 'password123',
        ]);

    $response->assertRedirect('/team')
        ->assertSessionHasErrors('limit');

    expect(User::query()->where('email', 'second@example.com')->exists())->toBeFalse();
});

test('owner on Basic plan can add, update role, and remove a team member within user limit', function () {
    $basicPlan = Plan::query()->where('slug', 'basic')->firstOrFail();
    $tenant = Tenant::factory()->create();
    Subscription::factory()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $basicPlan->id,
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    $this->actingAs($owner)->post('/team', [
        'name' => 'New Packer',
        'email' => 'newpacker@example.com',
        'role' => UserRole::Packer->value,
        'password' => 'password123',
    ])->assertRedirect('/team');

    $member = User::query()->where('email', 'newpacker@example.com')->firstOrFail();
    expect($member->role)->toBe(UserRole::Packer);

    $this->actingAs($owner)->patch("/team/{$member->id}", [
        'role' => UserRole::Manager->value,
    ])->assertRedirect('/team');

    expect($member->fresh()->role)->toBe(UserRole::Manager);

    $this->actingAs($owner)->delete("/team/{$member->id}")
        ->assertRedirect('/team');

    expect($member->fresh())->toBeNull();
});
