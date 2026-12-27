<x-app-layout :title="__('Billing and plans')" :subtitle="__('Current usage and subscription plans.')">
    <div class="space-y-6">
        @error('payment')
            <x-notice variant="critical" :title="__('Payment review')">{{ $message }}</x-notice>
        @enderror
        @if ($currentSubscription?->billing_terms['balance'] ?? 0)
            <p>{{ __('Available credit') }} <x-money :amount="$currentSubscription->billing_terms['balance'] / 100" /></p>
        @endif
        @if ($pending = $currentSubscription?->scheduledPlan)
            <section class="app-card space-y-4">
                @if (! $pending->is_active)
                    <p>{{ __('The selected plan is no longer available. Choose another plan.') }}</p>
                @elseif ($currentSubscription->ends_on)
                    <p>{{ __('Scheduled change to :plan on :date.', ['plan' => $pending->name, 'date' => $currentSubscription->ends_on->copy()->addDay()->format('d M Y')]) }}</p>
                    @if ($pending->price_bdt > 0)
                        <p>{{ __('Return here on that date to pay. Your shop will use Free until checkout is complete.') }}</p>
                    @endif
                @else
                    <p>{{ __('Your shop is on Free. Complete checkout to activate :plan.', ['plan' => $pending->name]) }}</p>
                    <x-button :href="route('billing.checkout', $pending)">{{ __('Complete checkout') }}</x-button>
                @endif
                <form method="POST" action="{{ route('billing.cancel-scheduled') }}">
                    @csrf
                    @method('DELETE')
                    <x-button type="submit" variant="secondary">{{ __('Cancel scheduled change') }}</x-button>
                </form>
            </section>
        @endif

        <!-- Usage summary -->
        <div data-tour="billing-usage" class="grid gap-5 sm:grid-cols-3">
            <div class="app-card">
                <x-stat :label="__('Current plan')" :value="$currentPlan?->name ?? 'Free'" />
            </div>
            <div class="app-card-dark">
                <x-stat
                    :dark="true"
                    :label="__('Orders this month')"
                    :value="$orderLimit !== null ? __(':used of :limit', ['used' => $ordersUsed, 'limit' => $orderLimit]) : __(':used (Unlimited)', ['used' => $ordersUsed])"
                />
            </div>
            <div class="app-card">
                <x-stat :label="__('Team members')" :value="__(':used of :limit', ['used' => $userCount, 'limit' => $userLimit])" />
            </div>
        </div>

        @if ($currentSubscription?->ends_on)
            <p class="font-mono text-xs text-wizard/70">
                {{ __('Current billing cycle ends on :date.', ['date' => $currentSubscription->ends_on->format('d M Y')]) }}
            </p>
        @endif

        <!-- Three-column plans comparison -->
        <div data-tour="billing-plans" class="grid grid-cols-1 md:grid-cols-3 gap-5">
            @foreach ($plans as $plan)
                @php
                    $isCurrent = $currentPlan && $currentPlan->id === $plan->id;
                @endphp
                <div class="{{ $isCurrent ? 'app-card-dark' : 'app-card' }} flex flex-col justify-between">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-xl font-medium">
                                <span class="{{ $isCurrent ? 'wz-hl-w' : 'wz-hl' }}">{{ $plan->name }}</span>
                            </h2>
                            @if ($isCurrent)
                                <span class="font-mono text-xs text-lime">{{ __('Current plan') }}</span>
                            @endif
                        </div>

                        <p class="text-3xl font-medium tabular-nums {{ $isCurrent ? 'text-white' : 'text-wizard' }}">
                            <x-money :amount="$plan->price_bdt" />
                            <span class="font-mono text-xs font-normal {{ $isCurrent ? 'text-white/70' : 'text-wizard/65' }}">{{ __('/ month') }}</span>
                        </p>

                        <ul class="space-y-2 pt-3 border-t {{ $isCurrent ? 'border-white/15 text-white/90' : 'border-wizard/15 text-wizard' }} text-sm">
                            <li>
                                <span class="{{ $isCurrent ? 'text-lime' : '' }}">✓</span>
                                {{ $plan->order_limit !== null ? __(':limit orders per month', ['limit' => $plan->order_limit]) : __('Unlimited orders per month') }}
                            </li>
                            <li>
                                <span class="{{ $isCurrent ? 'text-lime' : '' }}">✓</span>
                                {{ $plan->product_limit !== null ? __('Up to :limit products', ['limit' => $plan->product_limit]) : __('Unlimited products') }}
                            </li>
                            <li>
                                <span class="{{ $isCurrent ? 'text-lime' : '' }}">✓</span>
                                {{ __(':limit team member(s)', ['limit' => $plan->user_limit]) }}
                            </li>
                            <li>
                                <span class="{{ $isCurrent ? 'text-lime' : '' }}">✓</span>
                                {{ $plan->hasFeature('courier') ? __('Courier dispatch included') : __('No courier dispatch') }}
                            </li>
                            <li>
                                <span class="{{ $isCurrent ? 'text-lime' : '' }}">✓</span>
                                {{ $plan->hasFeature('reports') ? __('Dashboard chart & top products included') : __('Headline dashboard metrics only') }}
                            </li>
                            <li>
                                <span class="{{ $isCurrent ? 'text-lime' : '' }}">✓</span>
                                {{ $plan->hasFeature('storefront') ? __('Public storefront & direct COD checkout included') : __('No public storefront') }}
                            </li>
                        </ul>
                    </div>

                    <div class="pt-6">
                        @if ($isCurrent && $plan->price_bdt > 0)
                            <x-button variant="secondary" :href="route('billing.checkout', $plan)" class="w-full">{{ __('Renew plan') }}</x-button>
                        @elseif ($isCurrent)
                            <span class="inline-flex w-full items-center justify-center rounded-[10px] border border-white/25 px-4 py-2.5 font-mono text-sm text-white/70">
                                {{ __('Current plan') }}
                            </span>
                        @else
                            <x-button :href="route('billing.checkout', $plan)" class="w-full">{{ $currentSubscription?->ends_on && $plan->price_bdt < $currentPlan?->price_bdt ? ($plan->price_bdt > 0 ? __('Schedule downgrade') : __('Cancel at cycle end')) : __('Choose plan') }}</x-button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        @if ($transactions->isNotEmpty())
            <section class="app-card space-y-4">
                <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Recent payment transactions') }}</span></h2>

                <div class="hidden sm:block">
                    <x-table :headers="[
                        __('Invoice'),
                        __('Plan'),
                        __('Gateway'),
                        ['label' => __('Amount'), 'align' => 'right'],
                        __('Reference'),
                        __('Status'),
                        __('Date'),
                    ]">
                        @foreach ($transactions as $tx)
                            @php
                                $txBadge = match ($tx->status) {
                                    'paid' => 'delivered',
                                    'failed', 'cancelled' => 'danger',
                                    default => 'pending',
                                };
                            @endphp
                            <tr class="h-[52px] hover:bg-surface">
                                <td class="py-3 px-2 font-medium text-ink tabular-nums">{{ $tx->merchant_invoice }}</td>
                                <td class="py-3 px-2">{{ $tx->plan?->name ?? '—' }}</td>
                                <td class="py-3 px-2 capitalize">{{ $tx->gateway }}</td>
                                <td class="py-3 px-2 text-right font-medium"><x-money :amount="$tx->amount_bdt" /></td>
                                <td class="py-3 px-2 text-xs text-muted tabular-nums">{{ $tx->transaction_id ?? '—' }}</td>
                                <td class="py-3 px-2"><x-badge :status="$txBadge" :label="ucfirst($tx->status)" /></td>
                                <td class="py-3 px-2 text-xs text-muted whitespace-nowrap">{{ $tx->created_at->format('d M Y') }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                </div>

                <div class="sm:hidden divide-y divide-line border-t border-b border-line">
                    @foreach ($transactions as $tx)
                        @php
                            $txBadge = match ($tx->status) {
                                'paid' => 'delivered',
                                'failed', 'cancelled' => 'danger',
                                default => 'pending',
                            };
                        @endphp
                        <div class="py-3.5 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-ink tabular-nums">{{ $tx->merchant_invoice }}</span>
                                <x-badge :status="$txBadge" :label="ucfirst($tx->status)" />
                            </div>
                            <p class="text-xs text-muted">
                                {{ $tx->plan?->name ?? '—' }} &middot; {{ ucfirst($tx->gateway) }} &middot; <x-money :amount="$tx->amount_bdt" />
                            </p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_billing_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'billing-usage', 'title' => __('tour.billing.usage_title'), 'body' => __('tour.billing.usage_body')],
            ['target' => 'billing-plans', 'title' => __('tour.billing.plans_title'), 'body' => __('tour.billing.plans_body')],
        ]"
    />
</x-app-layout>
