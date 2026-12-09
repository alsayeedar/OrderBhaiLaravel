@props([
    'amount' => 0,
])

@php
    $numeric = (float) $amount;
    $isNegative = $numeric < 0;
    $abs = abs($numeric);
    $hasDecimals = fmod($abs, 1.0) >= 0.005;
    $formatted = number_format($abs, $hasDecimals ? 2 : 0, '.', ',');
    $symbol = config('orderbhai.currency_symbol', '৳');
@endphp

<span {{ $attributes->merge(['class' => 'tabular-nums whitespace-nowrap']) }}>{{ $isNegative ? '-' : '' }}{{ $symbol }} {{ $formatted }}</span>
