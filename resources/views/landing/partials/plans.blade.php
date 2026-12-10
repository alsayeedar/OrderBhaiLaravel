<section id="plans" class="max-w-[1120px] mx-auto px-6 lg:px-8 py-16 lg:py-24 border-b border-line">
    <h2 class="text-[clamp(1.75rem,3vw,2.5rem)] leading-[1.15] font-semibold tracking-[-0.015em] text-ink">
        {{ __('landing.plans.headline') }}
    </h2>

    <div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach ($plans as $plan)
            @php
                $isBasic = $plan->slug === 'basic';
            @endphp
            <div class="p-6 flex flex-col justify-between bg-paper rounded-md {{ $isBasic ? 'border-2 border-ink' : 'border border-line' }}">
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-xl font-semibold text-ink">{{ $plan->name }}</h3>
                        @if ($isBasic)
                            <span class="text-xs font-semibold text-ink">{{ __('landing.plans.good_for_growing') }}</span>
                        @endif
                    </div>

                    <p class="text-3xl font-semibold text-ink tabular-nums">
                        ৳{{ number_format((float) $plan->price_bdt, 0) }}
                        <span class="text-sm font-normal text-muted">{{ __('landing.plans.per_month') }}</span>
                    </p>

                    <dl class="divide-y divide-line border-t border-b border-line text-sm">
                        <div class="py-3 flex justify-between gap-2">
                            <dt class="text-muted">{{ __('landing.plans.orders_row') }}</dt>
                            <dd class="font-medium text-ink tabular-nums">
                                {{ $plan->order_limit !== null ? $plan->order_limit : __('landing.plans.unlimited') }}
                            </dd>
                        </div>
                        <div class="py-3 flex justify-between gap-2">
                            <dt class="text-muted">{{ __('landing.plans.products_row') }}</dt>
                            <dd class="font-medium text-ink tabular-nums">
                                {{ $plan->product_limit !== null ? $plan->product_limit : __('landing.plans.unlimited') }}
                            </dd>
                        </div>
                        <div class="py-3 flex justify-between gap-2">
                            <dt class="text-muted">{{ __('landing.plans.users_row') }}</dt>
                            <dd class="font-medium text-ink tabular-nums">{{ $plan->user_limit }}</dd>
                        </div>
                        <div class="py-3 flex items-center justify-between gap-2">
                            <dt class="text-muted">{{ __('landing.plans.courier_row') }}</dt>
                            <dd class="flex items-center justify-end">
                                @if ($plan->hasFeature('courier'))
                                    <svg class="w-4 h-4 text-ink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span class="sr-only">{{ __('landing.plans.included') }}</span>
                                @else
                                    <svg class="w-4 h-4 text-disabled" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M18 6L6 18M6 6l12 12" />
                                    </svg>
                                    <span class="sr-only">{{ __('landing.plans.not_included') }}</span>
                                @endif
                            </dd>
                        </div>
                        <div class="py-3 flex items-center justify-between gap-2">
                            <dt class="text-muted">{{ __('landing.plans.storefront_row') }}</dt>
                            <dd class="flex items-center justify-end">
                                @if ($plan->hasFeature('storefront'))
                                    <svg class="w-4 h-4 text-ink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span class="sr-only">{{ __('landing.plans.included') }}</span>
                                @else
                                    <svg class="w-4 h-4 text-disabled" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M18 6L6 18M6 6l12 12" />
                                    </svg>
                                    <span class="sr-only">{{ __('landing.plans.not_included') }}</span>
                                @endif
                            </dd>
                        </div>
                        <div class="py-3 flex items-center justify-between gap-2">
                            <dt class="text-muted">{{ __('landing.plans.reports_row') }}</dt>
                            <dd class="flex items-center justify-end">
                                @if ($plan->hasFeature('reports'))
                                    <svg class="w-4 h-4 text-ink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span class="sr-only">{{ __('landing.plans.included') }}</span>
                                @else
                                    <svg class="w-4 h-4 text-disabled" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M18 6L6 18M6 6l12 12" />
                                    </svg>
                                    <span class="sr-only">{{ __('landing.plans.not_included') }}</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>

                <div class="pt-6">
                    <x-button
                        :href="route('register', ['plan' => $plan->slug])"
                        :variant="$isBasic ? 'primary' : 'secondary'"
                        class="w-full"
                    >
                        {{ $plan->slug === 'free' ? __('landing.plans.start_free') : __('landing.plans.choose', ['plan' => $plan->name]) }}
                    </x-button>
                </div>
            </div>
        @endforeach
    </div>

    <p class="mt-6 text-sm text-muted">
        {{ __('landing.plans.footnote') }}
    </p>
</section>
