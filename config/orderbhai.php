<?php

return [
    'risk_threshold' => (int) env('ORDERBHAI_RISK_THRESHOLD', 2),
    'currency_symbol' => '৳',
    'pathao_enabled' => env('PATHAO_ENABLED', false),
    'redx_enabled' => env('REDX_ENABLED', false),
    'steadfast_enabled' => env('STEADFAST_ENABLED', false),
    'default_courier' => env('COURIER_DEFAULT', 'mock'),
    'mock_payments' => env('ALLOW_MOCK_PAYMENTS', false) === true,
    'demo_mode' => (bool) env('DEMO_MODE', false),
];
