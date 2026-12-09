<section id="how-it-works" class="max-w-[1120px] mx-auto px-6 lg:px-8 py-16 lg:py-24 border-b border-line">
    <h2 class="text-[clamp(1.75rem,3vw,2.5rem)] leading-[1.15] font-semibold tracking-[-0.015em] text-ink">
        {{ __('landing.how.headline') }}
    </h2>

    <ol class="mt-10 divide-y divide-line border-t border-b border-line">
        @foreach (__('landing.how.steps') as $index => $step)
            <li class="py-6 grid grid-cols-1 md:grid-cols-12 gap-4 items-baseline">
                <div class="md:col-span-4 text-lg font-semibold text-ink">
                    {{ $index + 1 }}. {{ $step['title'] }}
                </div>
                <p class="md:col-span-8 text-base text-ink max-w-[65ch]">
                    {{ $step['body'] }}
                </p>
            </li>
        @endforeach
    </ol>

    <div class="mt-6">
        <a href="{{ route('register') }}" class="btn-tertiary">{{ __('landing.how.cta') }}</a>
    </div>
</section>
