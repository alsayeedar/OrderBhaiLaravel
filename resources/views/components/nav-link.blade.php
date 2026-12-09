@props(['active'])

@php
$classes = ($active ?? false)
    ? 'inline-flex items-center px-3 h-10 bg-ink text-paper text-sm font-medium'
    : 'inline-flex items-center px-3 h-10 bg-paper text-ink hover:bg-surface text-sm font-medium transition-colors duration-120';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
