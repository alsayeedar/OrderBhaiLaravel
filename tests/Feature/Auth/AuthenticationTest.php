<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});

test('login screen lists all demo credentials and supports one-click auto login', function (string $email, string $expectedRedirect) {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);

    $this->get('/login')
        ->assertOk()
        ->assertSee('One-click demo login')
        ->assertSee($email)
        ->assertSee('password');

    $this->post('/login/demo', ['email' => $email])
        ->assertRedirect($expectedRedirect);

    $this->assertAuthenticated();
    expect(auth()->user()->email)->toBe($email);
})->with([
    'super admin' => ['admin@orderbhai.test', '/admin'],
    'demo owner' => ['owner@orderbhai.test', '/dashboard'],
    'demo manager' => ['manager@orderbhai.test', '/dashboard'],
    'demo staff' => ['staff@orderbhai.test', '/dashboard'],
    'demo packer' => ['packer@orderbhai.test', '/dashboard'],
    'second owner' => ['sadia@orderbhai.test', '/dashboard'],
    'second staff' => ['sadia-staff@orderbhai.test', '/dashboard'],
]);

test('one-click demo login rejects non-demo emails and is disabled in production', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $otherUser = User::factory()->create(['email' => 'random@example.com']);

    $this->from('/login')
        ->post('/login/demo', ['email' => $otherUser->email])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    app()->detectEnvironment(fn () => 'production');
    config(['orderbhai.demo_mode' => false]);

    $this->get('/login')
        ->assertOk()
        ->assertDontSee('One-click demo login');

    $this->withSession(['_token' => 'test'])
        ->post('/login/demo', ['_token' => 'test', 'email' => 'owner@orderbhai.test'])
        ->assertNotFound();
});
