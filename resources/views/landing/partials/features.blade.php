<section class="max-w-[1120px] mx-auto px-6 lg:px-8 py-16 lg:py-24">
    <h2 class="text-[clamp(1.75rem,3vw,2.5rem)] leading-[1.15] font-semibold tracking-[-0.015em] text-ink">
        {{ __('landing.features.headline') }}
    </h2>

    <div class="mt-10 divide-y divide-line border-t border-b border-line">
        @foreach (__('landing.features.items') as $feature)
            <div class="py-5 grid grid-cols-1 md:grid-cols-12 gap-3 items-baseline">
                <h3 class="md:col-span-4 text-[18px] leading-[26px] font-semibold text-ink">
                    {{ $feature['title'] }}
                </h3>
                <p class="md:col-span-8 text-base text-ink max-w-[65ch]">
                    {{ $feature['body'] }}
                </p>
            </div>
        @endforeach
    </div>
</section>
