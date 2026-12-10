<x-app-layout :title="__('Billing and plans')">
    <x-page-header :title="__('Billing and plans')" :subtitle="__('Current usage and subscription plans.')" />

    <div class="mt-6 space-y-8">
        <!-- Usage summary -->
        <div data-tour="billing-usage" class="grid grid-cols-1 sm:grid-cols-3 border-b border-line divide-y sm:divide-y-0 sm:divide-x divide-line">
            <div class="sm:pr-4 py-2">
                <x-stat :label="__('Current plan')" :value="$currentPlan?->name ?? 'Free'" />
            </div>
            <div class="sm:px-4 py-2">
                <x-stat
                    :label="__('Orders this month')"
                    :value="$orderLimit !== null ? __(':used of :limit', ['used' => $ordersUsed, 'limit' => $orderLimit]) : __(':used (Unlimited)', ['used' => $ordersUsed])"
                />
            </div>
            <div class="sm:pl-4 py-2">
                <x-stat :label="__('Team members')" :value="__(':used of :limit', ['used' => $userCount, 'limit' => $userLimit])" />
            </div>
        </div>

        @if ($currentSubscription?->ends_on)
            <p class="text-sm text-muted">
                {{ __('Current billing cycle ends on :date.', ['date' => $currentSubscription->ends_on->format('d M Y')]) }}
            </p>
        @endif

        <!-- Three-column plans comparison -->
        <div data-tour="billing-plans" class="grid grid-cols-1 md:grid-cols-3 gap-6">
            @foreach ($plans as $plan)
                @php
                    $isCurrent = $currentPlan && $currentPlan->id === $plan->id;
                @endphp
                <div class="p-6 flex flex-col justify-between bg-paper rounded-md {{ $isCurrent ? 'border-2 border-ink' : 'border border-line' }}">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-xl font-semibold text-ink">{{ $plan->name }}</h2>
                            @if ($isCurrent)
                                <span class="text-xs font-semibold text-ink">{{ __('Current plan') }}</span>
                            @endif
                        </div>

                        <p class="text-3xl font-semibold text-ink tabular-nums">
                            <x-money :amount="$plan->price_bdt" />
                            <span class="text-sm font-normal text-muted">{{ __('/ month') }}</span>
                        </p>

                        <ul class="space-y-2 pt-2 border-t border-line text-sm text-ink">
                            <li>
                                {{ $plan->order_limit !== null ? __(':limit orders per month', ['limit' => $plan->order_limit]) : __('Unlimited orders per month') }}
                            </li>
                            <li>
                                {{ $plan->product_limit !== null ? __('Up to :limit products', ['limit' => $plan->product_limit]) : __('Unlimited products') }}
                            </li>
                            <li>
                                {{ __(':limit team member(s)', ['limit' => $plan->user_limit]) }}
                            </li>
                            <li>
                                {{ $plan->hasFeature('courier') ? __('Courier dispatch included') : __('No courier dispatch') }}
                            </li>
                            <li>
                                {{ $plan->hasFeature('reports') ? __('Dashboard chart & top products included') : __('Headline dashboard metrics only') }}
                            </li>
                            <li>
                                {{ $plan->hasFeature('storefront') ? __('Public storefront & direct COD checkout included') : __('No public storefront') }}
                            </li>
                        </ul>
                    </div>

                    <div class="pt-6">
                        @if ($isCurrent)
                            <x-button variant="secondary" class="w-full" :disabled="true">{{ __('Current plan') }}</x-button>
                        @else
                            <x-button :href="route('billing.checkout', $plan)" class="w-full">{{ __('Choose plan') }}</x-button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_billing_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'billing-usage', 'title' => __('tour.billing.usage_title'), 'body' => __('tour.billing.usage_body')],
            ['target' => 'billing-plans', 'title' => __('tour.billing.plans_title'), 'body' => __('tour.billing.plans_body')],
        ]"
    />
</x-app-layout>
