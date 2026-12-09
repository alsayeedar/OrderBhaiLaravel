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

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('registering creates a tenant, an owner, and a Free subscription', function () {
    $response = $this->post('/register', [
        'shop_name' => 'Dhaka Looms',
        'name' => 'Ayesha Siddika',
        'phone' => '+88 01712-345678',
        'email' => 'ayesha@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->where('email', 'ayesha@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe(UserRole::Owner)
        ->and($user->is_super_admin)->toBeFalse();

    $tenant = Tenant::query()->find($user->tenant_id);
    expect($tenant)->not->toBeNull()
        ->and($tenant->shop_name)->toBe('Dhaka Looms')
        ->and($tenant->slug)->toBe('dhaka-looms')
        ->and($tenant->owner_phone)->toBe('01712345678')
        ->and($tenant->status)->toBe('active');

    $subscription = Subscription::withoutGlobalScopes()
        ->where('tenant_id', $tenant->id)
        ->first();
    $freePlan = Plan::query()->where('slug', 'free')->first();

    expect($subscription)->not->toBeNull()
        ->and($subscription->plan_id)->toBe($freePlan->id)
        ->and($subscription->status)->toBe('active')
        ->and($subscription->ends_on)->toBeNull();
});

test('registering generates unique slugs when shop names collide', function () {
    $this->post('/register', [
        'shop_name' => 'Dhaka Looms',
        'name' => 'Owner One',
        'phone' => '01712345678',
        'email' => 'one@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    auth()->logout();

    $this->post('/register', [
        'shop_name' => 'Dhaka Looms',
        'name' => 'Owner Two',
        'phone' => '01812345678',
        'email' => 'two@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect(Tenant::query()->pluck('slug')->all())->toBe(['dhaka-looms', 'dhaka-looms-2']);
});

test('registration rolls back completely if subscription creation fails', function () {
    Subscription::creating(function () {
        throw new RuntimeException('Simulated subscription error');
    });

    $this->post('/register', [
        'shop_name' => 'Rollback Shop',
        'name' => 'Owner',
        'phone' => '01712345678',
        'email' => 'rollback@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertStatus(500);

    expect(Tenant::query()->where('shop_name', 'Rollback Shop')->exists())->toBeFalse()
        ->and(User::query()->where('email', 'rollback@example.com')->exists())->toBeFalse();
});
