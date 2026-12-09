@props([
    'variant' => 'default',
    'title' => null,
])

@php
    $variantClasses = match ($variant) {
        'important' => 'border border-danger-line bg-danger-soft text-ink rounded-md',
        'critical' => 'border border-danger bg-danger-soft text-ink rounded-md',
        default => 'border border-ink bg-paper text-ink rounded-md',
    };

    $titleClasses = match ($variant) {
        'important', 'critical' => 'text-danger',
        default => 'text-ink',
    };
@endphp

<div {{ $attributes->merge(['class' => "p-4 {$variantClasses}"]) }} role="status">
    @if ($title)
        <p class="text-sm font-semibold {{ $titleClasses }}">{{ $title }}</p>
    @endif
    <div class="text-sm {{ $title ? 'mt-1' : '' }}">
        {{ $slot }}
    </div>
</div>
