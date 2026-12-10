@php
    $adminTourSteps = [
        ['target' => 'admin-kpis', 'title' => __('tour.admin.kpis_title'), 'body' => __('tour.admin.kpis_body')],
        ['target' => 'admin-modules', 'title' => __('tour.admin.modules_title'), 'body' => __('tour.admin.modules_body')],
        ['target' => 'admin-plans', 'title' => __('tour.admin.plans_title'), 'body' => __('tour.admin.plans_body')],
        ['target' => 'admin-shops', 'title' => __('tour.admin.shops_title'), 'body' => __('tour.admin.shops_body')],
    ];
@endphp

<x-app-layout :title="__('Platform Admin')">
    <x-page-header :title="__('Platform Admin')" :subtitle="__('Platform-wide shops, orders, and subscription revenue')">
        <x-slot:actions>
            <x-button type="button" variant="secondary" x-data @click="$dispatch('start-product-tour')">
                {{ __('tour.button') }}
            </x-button>
            <x-button :href="route('admin.tenants.index')" :full-mobile="true" data-tour="admin-shops">{{ __('Manage shops') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-8">
        @if ($suspendedTenants > 0)
            <x-notice variant="important" :title="__(':count suspended shop(s) on the platform.', ['count' => $suspendedTenants])">
                <a href="{{ route('admin.tenants.index', ['status' => 'suspended']) }}" class="underline underline-offset-[3px] font-medium">
                    {{ __('Review suspended shops') }}
                </a>
            </x-notice>
        @endif

        <!-- Headline KPI strip -->
        <div data-tour="admin-kpis" class="grid grid-cols-2 xl:grid-cols-4 border border-line rounded-md overflow-hidden divide-y xl:divide-y-0 xl:divide-x divide-line">
            <div class="p-5">
                <x-stat
                    :label="__('Total shops')"
                    :value="$totalTenants"
                    :helper="__(':active active · :suspended suspended', ['active' => $activeTenants, 'suspended' => $suspendedTenants])"
                />
            </div>
            <div class="p-5 border-l border-line xl:border-l-0">
                <x-stat
                    :label="__('Orders this month')"
                    :value="$ordersThisMonth"
                    :helper="__(':today created today', ['today' => $ordersToday])"
                />
            </div>
            <div class="p-5">
                <x-stat
                    :label="__('Est. monthly revenue')"
                    :helper="__(':paid active paid subscriptions', ['paid' => $paidTenantsCount])"
                >
                    <x-slot:value><x-money :amount="$estimatedMonthlyRevenue" /></x-slot:value>
                </x-stat>
            </div>
            <div class="p-5 border-l border-line xl:border-l-0">
                <x-stat
                    :label="__('Platform GMV (month)')"
                    :helper="__('Pending COD across shops: :cod', ['cod' => '৳ ' . number_format($platformPendingCod, 0)])"
                >
                    <x-slot:value><x-money :amount="$platformGmvThisMonth" /></x-slot:value>
                </x-stat>
            </div>
        </div>

        <!-- Quick admin modules strip -->
        <div data-tour="admin-modules" class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="{{ route('admin.plans.index') }}" class="border border-line rounded-md p-4 hover:border-ink hover:bg-surface transition-colors duration-120 block">
                <p class="text-sm font-semibold text-ink">{{ __('Manage plans') }}</p>
                <p class="text-xs text-muted mt-1">{{ __('Pricing, order limits & features') }}</p>
            </a>
            <a href="{{ route('admin.subscriptions.index') }}" class="border border-line rounded-md p-4 hover:border-ink hover:bg-surface transition-colors duration-120 block">
                <p class="text-sm font-semibold text-ink">{{ __('Subscriptions ledger') }}</p>
                <p class="text-xs text-muted mt-1">{{ __('Renewals, refs & expiry checks') }}</p>
            </a>
            <a href="{{ route('admin.users.index') }}" class="border border-line rounded-md p-4 hover:border-ink hover:bg-surface transition-colors duration-120 block">
                <p class="text-sm font-semibold text-ink">{{ __('Platform users') }}</p>
                <p class="text-xs text-muted mt-1">{{ __('Search owners & team staff') }}</p>
            </a>
            <a href="{{ route('admin.system.index') }}" class="border border-line rounded-md p-4 hover:border-ink hover:bg-surface transition-colors duration-120 block">
                <p class="text-sm font-semibold text-ink">{{ __('System & sync') }}</p>
                <p class="text-xs text-muted mt-1">{{ __('Shipment sync & queue health') }}</p>
            </a>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <!-- Plan breakdown -->
            <section data-tour="admin-plans" class="xl:col-span-5 border border-line rounded-md p-6 space-y-4">
                <h2 class="text-lg font-semibold text-ink">{{ __('Active subscriptions by plan') }}</h2>

                <div class="divide-y divide-line border-t border-b border-line">
                    @foreach ($planBreakdown as $plan)
                        @php
                            $share = $totalActiveSubscriptions > 0
                                ? round(($plan->active_count / $totalActiveSubscriptions) * 100)
                                : 0;
                            $planRevenue = (float) $plan->price_bdt * $plan->active_count;
                        @endphp
                        <div class="py-4 space-y-2">
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-semibold text-ink">
                                    {{ $plan->name }}
                                    <span class="text-xs font-normal text-muted ml-1">
                                        (<x-money :amount="$plan->price_bdt" />/mo)
                                    </span>
                                </span>
                                <span class="tabular-nums font-medium text-ink">
                                    {{ __(':count shops', ['count' => $plan->active_count]) }}
                                </span>
                            </div>

                            <div class="w-full h-2 bg-surface border border-line rounded overflow-hidden">
                                <div class="h-full bg-ink" style="width: {{ $share }}%"></div>
                            </div>

                            <div class="flex items-center justify-between text-xs text-muted">
                                <span>{{ __(':pct% of active shops', ['pct' => $share]) }}</span>
                                <span>{{ __('Revenue:') }} <x-money :amount="$planRevenue" /></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- Recent shops -->
            <section class="xl:col-span-7 border border-line rounded-md p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-ink">{{ __('Recently registered shops') }}</h2>
                    <a href="{{ route('admin.tenants.index') }}" class="btn-tertiary min-h-0">{{ __('All shops') }}</a>
                </div>

                @if ($recentTenants->isEmpty())
                    <x-empty-state :message="__('No shops registered yet.')" />
                @else
                    <x-table :headers="[__('Shop'), __('Plan'), ['label' => __('Users'), 'align' => 'right'], ['label' => __('Orders'), 'align' => 'right'], __('Status'), __('Action')]">
                        @foreach ($recentTenants as $tenant)
                            <tr class="h-[52px] hover:bg-surface">
                                <td class="py-3 px-2 font-medium text-ink">
                                    <a href="{{ route('admin.tenants.show', $tenant) }}" class="underline underline-offset-[3px]">
                                        {{ $tenant->shop_name }}
                                    </a>
                                    <div class="text-xs text-muted">{{ $tenant->slug }}</div>
                                </td>
                                <td class="py-3 px-2">{{ $tenant->currentPlan()?->name ?? __('None') }}</td>
                                <td class="py-3 px-2 text-right tabular-nums">{{ $tenant->users_count }}</td>
                                <td class="py-3 px-2 text-right tabular-nums">{{ $tenant->orders_count }}</td>
                                <td class="py-3 px-2">
                                    <x-badge :status="$tenant->status === 'active' ? 'confirmed' : 'returned'" :label="ucfirst($tenant->status)" />
                                </td>
                                <td class="py-3 px-2">
                                    <a href="{{ route('admin.tenants.show', $tenant) }}" class="btn-tertiary min-h-0">{{ __('Manage') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </section>
        </div>
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_admin_' . (auth()->id() ?? 0)"
        :steps="$adminTourSteps"
        :auto-start="false"
    />
</x-app-layout>
