<x-app-layout :title="__('Subscriptions')">
    <x-page-header :title="__('Subscriptions & billing ledger')" :subtitle="__('Platform-wide subscription history, renewals, and expiry checks')">
        <x-slot:actions>
            <form data-tour="admin-subs-expire" method="POST" action="{{ route('admin.subscriptions.expire') }}">
                @csrf
                <x-button type="submit" variant="secondary" :full-mobile="true">{{ __('Run expiry check') }}</x-button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-6">
        <div data-tour="admin-subs-kpis" class="grid grid-cols-2 xl:grid-cols-4 border border-line rounded-md overflow-hidden divide-y xl:divide-y-0 xl:divide-x divide-line">
            <div class="p-5">
                <x-stat :label="__('Active subscriptions')" :value="$activeCount" />
            </div>
            <div class="p-5 border-l border-line xl:border-l-0">
                <x-stat :label="__('Active paid')" :value="$activePaidCount" />
            </div>
            <div class="p-5">
                <x-stat :label="__('Expiring in 7 days')" :value="$expiringSoonCount" />
            </div>
            <div class="p-5 border-l border-line xl:border-l-0">
                <x-stat :label="__('Expired / cancelled')" :value="$endedCount" />
            </div>
        </div>

        <form method="GET" action="{{ route('admin.subscriptions.index') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="flex-1 max-w-sm">
                <x-label for="sub-search" :value="__('Search')" />
                <x-input id="sub-search" name="search" type="search" :value="$search" placeholder="{{ __('Shop name or payment ref') }}" />
            </div>
            <div>
                <x-label for="sub-status" :value="__('Status')" />
                <x-select id="sub-status" name="status" class="w-40">
                    <option value="all" @selected($activeStatus === 'all')>{{ __('All statuses') }}</option>
                    <option value="active" @selected($activeStatus === 'active')>{{ __('Active') }}</option>
                    <option value="expired" @selected($activeStatus === 'expired')>{{ __('Expired') }}</option>
                    <option value="cancelled" @selected($activeStatus === 'cancelled')>{{ __('Cancelled') }}</option>
                </x-select>
            </div>
            <div>
                <x-label for="sub-plan" :value="__('Plan')" />
                <x-select id="sub-plan" name="plan" class="w-40">
                    <option value="all" @selected($activePlan === 'all')>{{ __('All plans') }}</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->slug }}" @selected($activePlan === $plan->slug)>{{ $plan->name }}</option>
                    @endforeach
                </x-select>
            </div>
            <div class="flex gap-2">
                <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
                @if ($search !== '' || $activeStatus !== 'all' || $activePlan !== 'all')
                    <x-button variant="tertiary" :href="route('admin.subscriptions.index')">{{ __('Clear') }}</x-button>
                @endif
            </div>
        </form>

        @if ($subscriptions->isEmpty())
            <x-empty-state :message="__('No subscriptions match this filter.')" />
        @else
            <div data-tour="admin-subs-list" class="space-y-6">
            <div class="hidden sm:block">
                <x-table :headers="[__('Shop'), __('Plan'), ['label' => __('Price'), 'align' => 'right'], __('Period'), __('Reference'), __('Status')]">
                    @foreach ($subscriptions as $subscription)
                        @php
                            $expiringSoon = $subscription->status === 'active'
                                && $subscription->ends_on !== null
                                && $subscription->ends_on->lte(now('Asia/Dhaka')->addDays(7));
                            $badgeStatus = match ($subscription->status) {
                                'active' => 'confirmed',
                                'expired' => 'returned',
                                default => 'cancelled',
                            };
                        @endphp
                        <tr class="h-[52px] hover:bg-surface">
                            <td class="py-3 px-2 font-medium text-ink">
                                @if ($subscription->tenant)
                                    <a href="{{ route('admin.tenants.show', $subscription->tenant) }}" class="underline underline-offset-[3px]">
                                        {{ $subscription->tenant->shop_name }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="py-3 px-2">{{ $subscription->plan?->name ?? '—' }}</td>
                            <td class="py-3 px-2 text-right"><x-money :amount="$subscription->plan?->price_bdt ?? 0" /></td>
                            <td class="py-3 px-2 text-sm text-muted whitespace-nowrap">
                                {{ $subscription->starts_on->format('d M Y') }}
                                &ndash;
                                {{ $subscription->ends_on?->format('d M Y') ?? __('Ongoing') }}
                                @if ($expiringSoon)
                                    <span class="ml-1.5 text-xs font-semibold text-ink">{{ __('Expiring soon') }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-2 text-xs text-muted tabular-nums">{{ $subscription->payment_reference ?? '—' }}</td>
                            <td class="py-3 px-2">
                                <x-badge :status="$badgeStatus" :label="ucfirst($subscription->status)" />
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            </div>

            <div class="sm:hidden divide-y divide-line border-t border-b border-line">
                @foreach ($subscriptions as $subscription)
                    <div class="py-4 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-ink">{{ $subscription->tenant?->shop_name ?? '—' }}</span>
                            <span class="text-xs font-medium text-ink">{{ ucfirst($subscription->status) }}</span>
                        </div>
                        <p class="text-sm text-muted">
                            {{ $subscription->plan?->name }} &middot; {{ $subscription->starts_on->format('d M Y') }} – {{ $subscription->ends_on?->format('d M Y') ?? __('Ongoing') }}
                        </p>
                    </div>
                @endforeach
            </div>

            <div>
                {{ $subscriptions->links() }}
            </div>
            </div>
        @endif
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_admin_subs_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'admin-subs-kpis', 'title' => __('tour.admin_subs.kpis_title'), 'body' => __('tour.admin_subs.kpis_body')],
            ['target' => 'admin-subs-list', 'title' => __('tour.admin_subs.list_title'), 'body' => __('tour.admin_subs.list_body')],
            ['target' => 'admin-subs-expire', 'title' => __('tour.admin_subs.expire_title'), 'body' => __('tour.admin_subs.expire_body')],
        ]"
    />
</x-app-layout>
