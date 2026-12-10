<?php

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;

test('owner can update shop settings with normalized phone', function () {
    $tenant = Tenant::factory()->create(['shop_name' => 'Old Name']);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    $this->actingAs($owner)
        ->put('/settings', [
            'shop_name' => 'New Dhaka Shop',
            'owner_phone' => '+8801812-345678',
            'address' => 'Banani, Dhaka',
        ])
        ->assertRedirect('/settings')
        ->assertSessionHasNoErrors();

    $tenant->refresh();
    expect($tenant->shop_name)->toBe('New Dhaka Shop')
        ->and($tenant->owner_phone)->toBe('01812345678')
        ->and($tenant->address)->toBe('Banani, Dhaka');
});

test('owner can check store slug availability while taken, reserved, or invalid slugs are rejected', function () {
    $tenantA = Tenant::factory()->create(['slug' => 'alpha-craft']);
    Tenant::factory()->create(['slug' => 'beta-wear']);
    $owner = User::factory()->forTenant($tenantA, UserRole::Owner)->create();
    $manager = User::factory()->forTenant($tenantA, UserRole::Manager)->create();

    $this->actingAs($manager)->getJson('/settings/slug-availability?slug=fresh-shop')
        ->assertForbidden();

    $this->actingAs($owner)->getJson('/settings/slug-availability?slug=Fresh-Brand')
        ->assertOk()
        ->assertJson([
            'normalized' => 'fresh-brand',
            'available' => true,
        ]);

    $this->actingAs($owner)->getJson('/settings/slug-availability?slug=beta-wear')
        ->assertOk()
        ->assertJson([
            'available' => false,
            'message' => 'This store link is already taken.',
        ]);

    $this->actingAs($owner)->getJson('/settings/slug-availability?slug=admin')
        ->assertOk()
        ->assertJson([
            'available' => false,
            'message' => 'This store link is reserved.',
        ]);

    $this->actingAs($owner)->getJson('/settings/slug-availability?slug=bad@slug!')
        ->assertOk()
        ->assertJson([
            'available' => false,
        ]);
});

test('owner can change store slug once a month and cannot bypass cooldown or uniqueness', function () {
    $tenant = Tenant::factory()->create(['slug' => 'dhaka-origin', 'slug_changed_at' => null]);
    $otherTenant = Tenant::factory()->create(['slug' => 'taken-boutique']);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();
    $staff = User::factory()->forTenant($tenant, UserRole::Staff)->create();

    $this->actingAs($staff)->put('/settings/slug', ['slug' => 'staff-hack'])->assertForbidden();

    // Taken slug rejected
    $this->actingAs($owner)->put('/settings/slug', ['slug' => 'taken-boutique'])
        ->assertSessionHasErrors('slug');

    // Valid first change succeeds
    $start = now();
    $this->travelTo($start);

    $this->actingAs($owner)->put('/settings/slug', ['slug' => 'Dhaka-Curated'])
        ->assertRedirect('/settings')
        ->assertSessionHasNoErrors();

    $tenant->refresh();
    expect($tenant->slug)->toBe('dhaka-curated')
        ->and($tenant->slug_changed_at)->not->toBeNull()
        ->and($tenant->canChangeSlug())->toBeFalse();

    // 15 days later: blocked by 1-month limit
    $this->travelTo($start->copy()->addDays(15));

    $this->actingAs($owner->fresh())->put('/settings/slug', ['slug' => 'another-name'])
        ->assertSessionHasErrors('slug');

    expect($tenant->fresh()->slug)->toBe('dhaka-curated');

    // 1 month later: allowed again
    $this->travelTo($start->copy()->addMonth()->addMinute());

    $this->actingAs($owner->fresh())->put('/settings/slug', ['slug' => 'curated-atelier'])
        ->assertRedirect('/settings')
        ->assertSessionHasNoErrors();

    expect($tenant->fresh()->slug)->toBe('curated-atelier');
});
