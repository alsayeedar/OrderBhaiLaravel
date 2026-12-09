@props([
    'variant' => 'default',
    'title' => null,
])

@php
    $variantClasses = match ($variant) {
        'important' => 'border-2 border-ink bg-paper text-ink',
        'critical' => 'border border-ink bg-ink text-paper',
        default => 'border border-ink bg-paper text-ink',
    };
@endphp

<div {{ $attributes->merge(['class' => "p-4 {$variantClasses}"]) }} role="status">
    @if ($title)
        <p class="text-sm font-semibold">{{ $title }}</p>
    @endif
    <div class="text-sm {{ $title ? 'mt-1' : '' }}">
        {{ $slot }}
    </div>
</div>
