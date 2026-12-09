@props(['active'])

@php
$classes = ($active ?? false)
    ? 'block w-full px-3 py-2.5 bg-ink text-paper text-start text-base font-medium'
    : 'block w-full px-3 py-2.5 bg-paper text-ink hover:bg-surface text-start text-base font-medium transition-colors duration-120';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
