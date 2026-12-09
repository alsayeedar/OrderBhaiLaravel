<section class="bg-ink text-paper py-16 lg:py-24">
    <div class="max-w-[1120px] mx-auto px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
        <div class="lg:col-span-6 space-y-6">
            <h2 class="text-[clamp(1.75rem,3vw,2.5rem)] leading-[1.15] font-semibold tracking-[-0.015em] text-paper">
                {{ __('landing.cod.headline') }}
            </h2>
            <p class="text-base leading-[1.6] text-paper max-w-[60ch]">
                {{ __('landing.cod.body') }}
            </p>
            <div>
                <a
                    href="{{ route('register') }}"
                    class="inline-flex items-center justify-center min-h-[40px] px-4 bg-paper text-ink border border-paper rounded-md text-sm font-medium hover:bg-ink hover:text-paper transition-colors duration-120"
                >
                    {{ __('landing.hero.cta_primary') }}
                </a>
            </div>
        </div>

        <div class="lg:col-span-6 border border-paper p-6">
            <dl class="divide-y divide-line-strong text-sm">
                <div class="py-3 flex justify-between gap-4">
                    <dt>{{ __('landing.cod.expected') }}</dt>
                    <dd class="tabular-nums font-medium">৳ 2,500</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt>{{ __('landing.cod.fee') }}</dt>
                    <dd class="tabular-nums">৳ 120</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt>{{ __('landing.cod.should_receive') }}</dt>
                    <dd class="tabular-nums font-medium">৳ 2,380</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt>{{ __('landing.cod.received') }}</dt>
                    <dd class="tabular-nums font-medium">৳ 2,380</dd>
                </div>
                <div class="pt-3 flex justify-between gap-4 font-semibold text-base">
                    <dt>{{ __('landing.cod.difference') }}</dt>
                    <dd class="tabular-nums">৳ 0 &middot; {{ __('landing.cod.settled') }}</dd>
                </div>
            </dl>
        </div>
    </div>
</section>
