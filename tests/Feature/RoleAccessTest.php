<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('role middleware allows owner on team and settings and blocks manager, staff, and packer', function (string $email, int $expectedStatus) {
    $user = User::query()->where('email', $email)->firstOrFail();

    $this->actingAs($user)->get('/team')->assertStatus($expectedStatus);
    $this->actingAs($user)->get('/settings')->assertStatus($expectedStatus);
})->with([
    'owner' => ['owner@orderbhai.test', 200],
    'manager' => ['manager@orderbhai.test', 403],
    'staff' => ['staff@orderbhai.test', 403],
    'packer' => ['packer@orderbhai.test', 403],
]);

test('regular shop users cannot access super admin routes', function (string $email) {
    $user = User::query()->where('email', $email)->firstOrFail();

    $this->actingAs($user)->get('/admin')->assertForbidden();
})->with([
    'owner@orderbhai.test',
    'manager@orderbhai.test',
    'staff@orderbhai.test',
    'packer@orderbhai.test',
]);

test('super admin logs in to /admin and cannot access owner shop routes', function () {
    $admin = User::query()->where('email', 'admin@orderbhai.test')->firstOrFail();

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard', absolute: false));

    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Platform Admin');
    $this->actingAs($admin)->get('/team')->assertForbidden();
    $this->actingAs($admin)->get('/settings')->assertForbidden();
});
