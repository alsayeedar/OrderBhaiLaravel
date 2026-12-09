@php
    $viewFiles = ['images/dashboard.png', 'images/order-detail.png', 'images/cod.png'];
@endphp

<section class="max-w-[1120px] mx-auto px-6 lg:px-8 py-16 lg:py-24 border-b border-line">
    <h2 class="text-[clamp(1.75rem,3vw,2.5rem)] leading-[1.15] font-semibold tracking-[-0.015em] text-ink">
        {{ __('landing.views.headline') }}
    </h2>

    <div class="mt-10 space-y-12">
        @foreach (__('landing.views.items') as $index => $item)
            @php
                $imgPath = $viewFiles[$index] ?? $viewFiles[0];
            @endphp
            <figure class="space-y-3">
                <div class="border border-ink rounded-md bg-paper overflow-x-auto">
                    <img
                        src="{{ asset($imgPath) }}"
                        alt="{{ $item['alt'] }}"
                        width="1440"
                        height="900"
                        loading="lazy"
                        class="block w-full min-w-[640px] h-auto"
                    >
                </div>
                <figcaption class="text-sm text-muted">
                    {{ $item['caption'] }}
                </figcaption>
            </figure>
        @endforeach
    </div>
</section>
