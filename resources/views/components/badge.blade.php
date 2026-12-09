@props([
    'status' => 'pending',
    'label' => null,
])

@php
    $value = $status instanceof \BackedEnum ? $status->value : strtolower((string) $status);

    $badgeClass = match ($value) {
        'confirmed' => 'badge-confirmed',
        'shipped', 'in_transit' => 'badge-shipped',
        'delivered', 'settled' => 'badge-delivered',
        'returned', 'short', 'danger', 'risk', 'suspended', 'failed' => 'badge-returned',
        'cancelled' => 'badge-cancelled',
        'excess' => 'badge-excess',
        default => 'badge-pending',
    };

    $displayText = $label ?? ucfirst(str_replace('_', ' ', $value));
@endphp

<span {{ $attributes->merge(['class' => "badge {$badgeClass}"]) }}>
    {{ __($displayText) }}
</span>
