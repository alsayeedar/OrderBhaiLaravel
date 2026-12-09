<section class="max-w-[1120px] mx-auto px-6 lg:px-8 py-16 lg:py-24 border-b border-line">
    <h2 class="text-[clamp(1.75rem,3vw,2.5rem)] leading-[1.15] font-semibold tracking-[-0.015em] text-ink">
        {{ __('landing.who.headline') }}
    </h2>

    <ul class="mt-8 divide-y divide-line border-t border-b border-line">
        @foreach (__('landing.who.lines') as $line)
            <li class="py-5 text-lg text-ink">{{ $line }}</li>
        @endforeach
    </ul>
</section>
