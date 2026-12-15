@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'pb-4 border-b border-wizard/15 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between']) }}>
    <div>
        <h1 class="text-2xl sm:text-[28px] leading-tight font-medium tracking-[-0.02em] text-wizard">
            {{ $title }}
        </h1>
        @if ($subtitle)
            <p class="mt-1 font-mono text-xs sm:text-sm text-wizard/65">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-3">
            {{ $actions }}
        </div>
    @endisset
</div>
