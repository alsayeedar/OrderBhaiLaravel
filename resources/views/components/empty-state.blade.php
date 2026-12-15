@props([
    'message',
])

<div {{ $attributes->merge(['class' => 'py-10 px-4 border-b border-wizard/15 text-left']) }}>
    <div class="flex items-start gap-3">
        @isset($icon)
            <div class="shrink-0 mt-0.5 text-wizard">
                {{ $icon }}
            </div>
        @endisset
        <div>
            <p class="text-base text-wizard/80">{{ $message }}</p>
            @isset($actions)
                <div class="mt-4">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    </div>
</div>
