<section class="border-t border-line py-16 lg:py-24 text-center">
    <div class="max-w-[1120px] mx-auto px-6 lg:px-8 space-y-6">
        <h2 class="text-[clamp(1.75rem,3vw,2.5rem)] leading-[1.15] font-semibold tracking-[-0.015em] text-ink">
            {{ __('landing.final.headline') }}
        </h2>
        <div>
            <x-button :href="route('register')" :full-mobile="true">
                {{ __('landing.final.cta') }}
            </x-button>
        </div>
    </div>
</section>
