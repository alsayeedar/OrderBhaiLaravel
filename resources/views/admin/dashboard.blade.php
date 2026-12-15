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
            <x-button :href="route('admin.tenants.index')" :full-mobile="true" data-tour="admin-shops">{{ __('Manage shops') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-6">
        @if ($suspendedTenants > 0)
            <x-notice variant="important" :title="__(':count suspended shop(s) on the platform.', ['count' => $suspendedTenants])">
                <a href="{{ route('admin.tenants.index', ['status' => 'suspended']) }}" class="underline underline-offset-4 font-medium">
                    {{ __('Review suspended shops') }}
                </a>
            </x-notice>
        @endif

        <!-- Headline KPI cards -->
        <section data-tour="admin-kpis" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Key numbers') }}">
            <div class="app-card">
                <x-stat
                    :label="__('Total shops')"
                    :value="$totalTenants"
                    :helper="__(':active active · :suspended suspended', ['active' => $activeTenants, 'suspended' => $suspendedTenants])"
                />
            </div>
            <div class="app-card">
                <x-stat
                    :label="__('Orders this month')"
                    :value="$ordersThisMonth"
                    :helper="__(':today created today', ['today' => $ordersToday])"
                />
            </div>
            <div class="app-card-dark">
                <x-stat
                    :dark="true"
                    :label="__('Est. monthly revenue')"
                    :helper="__(':paid active paid subscriptions', ['paid' => $paidTenantsCount])"
                >
                    <x-slot:value><x-money :amount="$estimatedMonthlyRevenue" /></x-slot:value>
                </x-stat>
            </div>
            <div class="app-card">
                <x-stat
                    :label="__('Platform GMV (month)')"
                    :helper="__('Pending COD across shops: :cod', ['cod' => '৳ ' . number_format($platformPendingCod, 0)])"
                >
                    <x-slot:value><x-money :amount="$platformGmvThisMonth" /></x-slot:value>
                </x-stat>
            </div>
        </section>

        <!-- Quick admin modules strip -->
        <section data-tour="admin-modules" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <a href="{{ route('admin.plans.index') }}" class="app-card p-5 hover:bg-mist/40 transition block">
                <span class="font-mono text-xs text-wizard/50">01</span>
                <p class="mt-1 text-base font-medium text-wizard">{{ __('Manage plans') }}</p>
                <p class="text-xs text-wizard/70 mt-1">{{ __('Pricing, order limits & features') }}</p>
            </a>
            <a href="{{ route('admin.subscriptions.index') }}" class="app-card p-5 hover:bg-mist/40 transition block">
                <span class="font-mono text-xs text-wizard/50">02</span>
                <p class="mt-1 text-base font-medium text-wizard">{{ __('Subscriptions ledger') }}</p>
                <p class="text-xs text-wizard/70 mt-1">{{ __('Renewals, refs & expiry checks') }}</p>
            </a>
            <a href="{{ route('admin.users.index') }}" class="app-card p-5 hover:bg-mist/40 transition block">
                <span class="font-mono text-xs text-wizard/50">03</span>
                <p class="mt-1 text-base font-medium text-wizard">{{ __('Platform users') }}</p>
                <p class="text-xs text-wizard/70 mt-1">{{ __('Search owners & team staff') }}</p>
            </a>
            <a href="{{ route('admin.system.index') }}" class="app-card p-5 hover:bg-mist/40 transition block">
                <span class="font-mono text-xs text-wizard/50">04</span>
                <p class="mt-1 text-base font-medium text-wizard">{{ __('System & sync') }}</p>
                <p class="text-xs text-wizard/70 mt-1">{{ __('Shipment sync & queue health') }}</p>
            </a>
        </section>

        <section class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <!-- Plan breakdown -->
            <div data-tour="admin-plans" class="xl:col-span-5 app-card space-y-4">
                <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Active subscriptions by plan') }}</span></h2>

                <div class="divide-y divide-wizard/10 border-t border-b border-wizard/10">
                    @foreach ($planBreakdown as $plan)
                        @php
                            $share = $totalActiveSubscriptions > 0
                                ? round(($plan->active_count / $totalActiveSubscriptions) * 100)
                                : 0;
                            $planRevenue = (float) $plan->price_bdt * $plan->active_count;
                        @endphp
                        <div class="py-4 space-y-2">
                            <div class="flex items-center justify-between text-sm">
                                <span class="font-semibold text-wizard">
                                    {{ $plan->name }}
                                    <span class="font-mono text-xs font-normal text-wizard/65 ml-1">
                                        (<x-money :amount="$plan->price_bdt" />/mo)
                                    </span>
                                </span>
                                <span class="tabular-nums font-medium text-wizard">
                                    {{ __(':count shops', ['count' => $plan->active_count]) }}
                                </span>
                            </div>

                            <div class="w-full h-2.5 bg-mist rounded-full overflow-hidden">
                                <div class="h-full rounded-full {{ $plan->slug === 'basic' ? 'bg-lime outline outline-1 outline-wizard' : 'bg-wizard' }}" style="width: {{ $share }}%"></div>
                            </div>

                            <div class="flex items-center justify-between font-mono text-xs text-wizard/65">
                                <span>{{ __(':pct% of active shops', ['pct' => $share]) }}</span>
                                <span>{{ __('Revenue:') }} <x-money :amount="$planRevenue" /></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Recent shops -->
            <div class="xl:col-span-7 app-card space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Recently registered shops') }}</span></h2>
                    <a href="{{ route('admin.tenants.index') }}" class="font-mono text-xs underline underline-offset-4">{{ __('All shops') }}</a>
                </div>

                @if ($recentTenants->isEmpty())
                    <x-empty-state :message="__('No shops registered yet.')" />
                @else
                    <x-table :headers="[__('Shop'), __('Plan'), ['label' => __('Users'), 'align' => 'right'], ['label' => __('Orders'), 'align' => 'right'], __('Status'), __('Action')]">
                        @foreach ($recentTenants as $tenant)
                            <tr class="h-[52px] hover:bg-mist/40">
                                <td class="py-3 px-2 font-medium text-wizard">
                                    <a href="{{ route('admin.tenants.show', $tenant) }}" class="underline underline-offset-4">
                                        {{ $tenant->shop_name }}
                                    </a>
                                    <div class="font-mono text-xs text-wizard/60">{{ $tenant->slug }}</div>
                                </td>
                                <td class="py-3 px-2">{{ $tenant->currentPlan()?->name ?? __('None') }}</td>
                                <td class="py-3 px-2 text-right tabular-nums">{{ $tenant->users_count }}</td>
                                <td class="py-3 px-2 text-right tabular-nums">{{ $tenant->orders_count }}</td>
                                <td class="py-3 px-2">
                                    <x-badge :status="$tenant->status === 'active' ? 'delivered' : 'suspended'" :label="ucfirst($tenant->status)" />
                                </td>
                                <td class="py-3 px-2">
                                    <a href="{{ route('admin.tenants.show', $tenant) }}" class="btn-tertiary min-h-0">{{ __('Manage') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </div>
        </section>
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_admin_' . (auth()->id() ?? 0)"
        :steps="$adminTourSteps"
        :auto-start="true"
    />
</x-app-layout>
