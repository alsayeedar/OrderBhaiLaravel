<?php

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;

test('users of a suspended shop cannot log in', function () {
    $tenant = Tenant::factory()->suspended()->create();
    $user = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('login', absolute: false))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('authenticated user of a suspended shop is logged out by SetTenantContext middleware', function () {
    $tenant = Tenant::factory()->suspended()->create();
    $user = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertRedirect(route('login', absolute: false))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});
