<?php

use Illuminate\Support\Facades\Blade;

it('configures OrderBhai app settings and timezone', function () {
    expect(config('app.name'))->toBe('OrderBhai')
        ->and(config('app.timezone'))->toBe('Asia/Dhaka')
        ->and(config('orderbhai.risk_threshold'))->toBe(2)
        ->and(config('orderbhai.currency_symbol'))->toBe('৳');
});

it('renders the landing page and login page', function () {
    $this->get('/')->assertOk()->assertSee('OrderBhai');
    $this->get('/login')->assertOk()->assertSee('Log in');
});

it('renders the styleguide in local or testing environments and hides it in production', function () {
    $this->get('/styleguide')->assertOk()->assertSee('OrderBhai Styleguide');

    app()->detectEnvironment(fn () => 'production');
    $this->get('/styleguide')->assertNotFound();
});

it('formats currency with the money component', function () {
    expect(trim(Blade::render('<x-money :amount="1250" />')))->toContain('৳ 1,250')
        ->and(trim(Blade::render('<x-money :amount="84500.5" />')))->toContain('৳ 84,500.50')
        ->and(trim(Blade::render('<x-money :amount="0" />')))->toContain('৳ 0');
});
