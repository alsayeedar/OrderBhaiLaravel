@props(['align' => 'right', 'width' => '48', 'contentClasses' => 'py-1 bg-paper'])

@php
$alignmentClasses = match ($align) {
    'left' => 'start-0',
    'top' => 'bottom-full mb-2',
    default => 'end-0',
};

$width = match ($width) {
    '48' => 'w-48',
    default => $width,
};
@endphp

<div class="relative" x-data="{ open: false }" @click.outside="open = false" @close.stop="open = false">
    <div @click="open = ! open">
        {{ $trigger }}
    </div>

    <div
        x-show="open"
        x-cloak
        class="absolute z-50 mt-2 {{ $width }} rounded-md border border-ink bg-paper {{ $alignmentClasses }}"
        @click="open = false"
    >
        <div class="{{ $contentClasses }}">
            {{ $content }}
        </div>
    </div>
</div>
