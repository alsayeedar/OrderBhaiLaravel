<section id="faq" class="max-w-[1120px] mx-auto px-6 lg:px-8 py-16 lg:py-24">
    <h2 class="text-[clamp(1.75rem,3vw,2.5rem)] leading-[1.15] font-semibold tracking-[-0.015em] text-ink">
        {{ __('landing.faq.headline') }}
    </h2>

    <div class="mt-8 divide-y divide-line border-t border-b border-line">
        @foreach (__('landing.faq.items') as $item)
            <details class="py-5 group">
                <summary class="cursor-pointer list-none flex items-center justify-between gap-4 text-lg font-medium text-ink">
                    <span>{{ $item['q'] }}</span>
                    <span class="text-sm text-muted group-open:hidden">+</span>
                    <span class="text-sm text-muted hidden group-open:inline">&minus;</span>
                </summary>
                <p class="mt-3 text-base text-muted max-w-[65ch]">
                    {{ $item['a'] }}
                </p>
            </details>
        @endforeach
    </div>
</section>
