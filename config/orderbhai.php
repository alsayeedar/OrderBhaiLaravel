<?php

return [
    'risk_threshold' => (int) env('ORDERBHAI_RISK_THRESHOLD', 2),
    'currency_symbol' => '৳',
    'default_courier' => env('COURIER_DEFAULT', 'mock'),
    'demo_mode' => (bool) env('DEMO_MODE', false),
];
