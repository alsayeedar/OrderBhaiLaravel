@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'pb-4 border-b border-line flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between']) }}>
    <div>
        <h1 class="text-[28px] leading-[36px] font-semibold tracking-[-0.01em] text-ink">
            {{ $title }}
        </h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-muted">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-3">
            {{ $actions }}
        </div>
    @endisset
</div>
