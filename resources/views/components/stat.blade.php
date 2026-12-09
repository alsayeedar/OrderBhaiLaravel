@props([
    'label',
    'value',
    'helper' => null,
])

<div {{ $attributes->merge(['class' => 'py-2']) }}>
    <p class="text-sm font-medium text-muted">{{ $label }}</p>
    <p class="mt-1 text-[32px] leading-[40px] font-semibold tracking-tight text-ink tabular-nums">
        {{ $value }}
    </p>
    @if ($helper)
        <p class="mt-1 text-xs text-muted">{{ $helper }}</p>
    @endif
</div>
