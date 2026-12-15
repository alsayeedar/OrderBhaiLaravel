@props([
    'title',
    'subtitle' => null,
])

@php
    $hasDesktopContent = filled($subtitle) || isset($actions);
@endphp

<div {{ $attributes->merge(['class' => $hasDesktopContent
    ? 'pb-4 border-b border-wizard/15 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between'
    : 'lg:hidden pb-4 border-b border-wizard/15']) }}>
    <div class="{{ $hasDesktopContent && ! filled($subtitle) ? 'lg:hidden' : '' }}">
        <h1 class="lg:hidden text-2xl leading-tight font-medium tracking-[-0.02em] text-wizard">
            {{ $title }}
        </h1>
        @if ($subtitle)
            <p class="mt-1 lg:mt-0 font-mono text-xs sm:text-sm text-wizard/65">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-3 lg:ml-auto">
            {{ $actions }}
        </div>
    @endisset
</div>
