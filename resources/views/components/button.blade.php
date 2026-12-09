@props([
    'variant' => 'primary',
    'type' => 'button',
    'href' => null,
    'disabled' => false,
    'fullMobile' => false,
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'btn-secondary',
        'tertiary' => 'btn-tertiary',
        'destructive' => 'btn-destructive',
        default => 'btn-primary',
    };

    $mobileClass = $fullMobile && $variant === 'primary' ? 'w-full sm:w-auto' : '';
    $classes = trim("{$variantClass} {$mobileClass}");
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" @disabled($disabled) {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
