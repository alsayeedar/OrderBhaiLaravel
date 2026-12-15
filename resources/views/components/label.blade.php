@props(['value' => null])

<label {{ $attributes->merge(['class' => 'block font-mono text-xs font-normal text-wizard mb-1.5']) }}>
    {{ $value ?? $slot }}
</label>
