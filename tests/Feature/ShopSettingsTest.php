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
