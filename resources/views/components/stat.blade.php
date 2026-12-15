@props([
    'label',
    'value',
    'helper' => null,
    'dark' => false,
])

<div {{ $attributes->merge(['class' => 'py-1']) }}>
    <p class="font-mono text-xs {{ $dark ? 'text-white/65' : 'text-wizard/65' }}">{{ $label }}</p>
    <p class="mt-2.5 text-3xl sm:text-4xl leading-none font-medium tracking-[-0.02em] tabular-nums {{ $dark ? 'text-lime' : 'text-wizard' }}">
        {{ $value }}
    </p>
    @if ($helper)
        <p class="mt-2.5 text-sm {{ $dark ? 'text-white/75' : 'text-wizard/75' }}">{{ $helper }}</p>
    @endif
</div>
