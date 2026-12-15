@props([
    'variant' => 'default',
    'title' => null,
])

@php
    $variantClasses = match ($variant) {
        'important' => 'border-[1.5px] border-danger-line bg-danger-soft text-wizard rounded-[16px]',
        'critical' => 'border-[1.5px] border-danger bg-danger-soft text-wizard rounded-[16px]',
        default => 'border-[1.5px] border-b-[4px] border-wizard bg-lime/20 text-wizard rounded-[16px]',
    };

    $titleClasses = match ($variant) {
        'important', 'critical' => 'text-danger',
        default => 'text-wizard',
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
