@props([
    'name',
    'show' => false,
    'title' => null,
    'description' => null,
    'focusable' => false,
])

<div
    x-data="{
        show: @js($show),
        focusables() {
            let selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])'
            return [...$el.querySelectorAll(selector)].filter(el => ! el.hasAttribute('disabled'))
        },
        firstFocusable() { return this.focusables()[0] },
        lastFocusable() { return this.focusables().slice(-1)[0] },
        nextFocusable() { return this.focusables()[this.nextFocusableIndex()] || this.firstFocusable() },
        prevFocusable() { return this.focusables()[this.prevFocusableIndex()] || this.lastFocusable() },
        nextFocusableIndex() { return (this.focusables().indexOf(document.activeElement) + 1) % (this.focusables().length + 1) },
        prevFocusableIndex() { return Math.max(0, this.focusables().indexOf(document.activeElement)) - 1 },
    }"
    x-init="$watch('show', value => {
        if (value) {
            document.body.classList.add('overflow-y-hidden');
            {{ $focusable ? 'setTimeout(() => firstFocusable()?.focus(), 50)' : '' }}
        } else {
            document.body.classList.remove('overflow-y-hidden');
        }
    })"
    x-on:open-modal.window="$event.detail == '{{ $name }}' ? show = true : null"
    x-on:close-modal.window="$event.detail == '{{ $name }}' ? show = false : null"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="show = false"
    x-on:keydown.tab.prevent="$event.shiftKey || nextFocusable().focus()"
    x-on:keydown.shift.tab.prevent="prevFocusable().focus()"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 overflow-y-auto"
    role="dialog"
    aria-modal="true"
>
    <div
        x-on:click="show = false"
        class="fixed inset-0"
        style="background-color: rgba(0, 0, 0, 0.6);"
    ></div>

    <div
        x-on:click.stop
        class="relative z-10 w-full max-w-[480px] bg-white text-wizard border-[1.5px] border-b-[6px] border-wizard rounded-[22px] p-6"
    >
        @if ($title)
            <h2 class="text-xl font-medium text-wizard mb-2"><span class="wz-hl">{{ $title }}</span></h2>
        @endif

        @if ($description)
            <p class="text-sm text-wizard/80 mb-4">{{ $description }}</p>
        @endif

        {{ $slot }}

        @isset($actions)
            <div class="mt-6 flex items-center justify-end gap-3">
                {{ $actions }}
            </div>
        @endisset
    </div>
</div>
