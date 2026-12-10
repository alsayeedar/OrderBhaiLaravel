@php
    $initialTab = session('active_tab', request()->query('tab', 'overview'));
    if ($errors->has('plan_id')) {
        $initialTab = 'plan';
    }
    if (! in_array($initialTab, ['overview', 'plan', 'access'], true)) {
        $initialTab = 'overview';
    }
@endphp

<x-app-layout :title="$tenant->shop_name">
    <x-page-header :title="$tenant->shop_name" :subtitle="$tenant->slug">
        <x-slot:actions>
            <x-badge :status="$tenant->status === 'active' ? 'confirmed' : 'returned'" :label="ucfirst($tenant->status)" />
            <x-button variant="secondary" :href="route('admin.tenants.index')">{{ __('Back to shops') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-6" x-data="{ tab: @js($initialTab) }">
        <!-- Usage & read-only metrics -->
        <div data-tour="admin-tenant-metrics" class="grid grid-cols-2 xl:grid-cols-4 border border-line rounded-md overflow-hidden divide-y xl:divide-y-0 xl:divide-x divide-line">
            <div class="p-5">
                <x-stat
                    :label="__('Current plan')"
                    :value="$currentPlan?->name ?? __('None')"
                    :helper="$currentSubscription?->ends_on ? __('Ends :date', ['date' => $currentSubscription->ends_on->format('d M Y')]) : __('No expiry date')"
                />
            </div>
            <div class="p-5 border-l border-line xl:border-l-0">
                <x-stat
                    :label="__('Monthly orders')"
                    :value="$orderLimit !== null ? __(':used / :limit', ['used' => $ordersUsed, 'limit' => $orderLimit]) : __(':used (Unlimited)', ['used' => $ordersUsed])"
                    :helper="__(':total lifetime orders', ['total' => $totalOrders])"
                />
            </div>
            <div class="p-5">
                <x-stat
                    :label="__('Team members')"
                    :value="__(':used / :limit', ['used' => $userCount, 'limit' => $userLimit])"
                    :helper="__(':delivered delivered orders', ['delivered' => $deliveredOrders])"
                />
            </div>
            <div class="p-5 border-l border-line xl:border-l-0">
                <x-stat :label="__('Pending COD')">
                    <x-slot:value><x-money :amount="$pendingCod" /></x-slot:value>
                    <x-slot:helper>{{ __('Awaiting courier settlement') }}</x-slot:helper>
                </x-stat>
            </div>
        </div>

        <div data-tour="admin-tenant-tabs" class="flex flex-wrap items-center gap-6 border-b border-line" role="tablist" aria-label="{{ __('Shop management sections') }}">
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'overview').toString()"
                @click="tab = 'overview'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'overview' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Overview') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'plan').toString()"
                @click="tab = 'plan'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'plan' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Change plan') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'access').toString()"
                @click="tab = 'access'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'access' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Workspace access') }}
            </button>
        </div>

        <!-- Overview tab -->
        <div data-tour="admin-tenant-quotas" x-show="tab === 'overview'" class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <section class="xl:col-span-6 border border-line rounded-md p-6 space-y-4">
                <h2 class="text-lg font-semibold text-ink">{{ __('Quota utilization') }}</h2>

                <div class="space-y-4">
                    <div class="space-y-1.5">
                        <div class="flex justify-between text-sm">
                            <span class="text-muted">{{ __('Monthly orders') }}</span>
                            <span class="font-medium text-ink tabular-nums">
                                {{ $orderLimit !== null ? "{$ordersUsed} / {$orderLimit}" : "{$ordersUsed} / ∞" }}
                            </span>
                        </div>
                        @if ($orderLimit !== null && $orderLimit > 0)
                            @php
                                $orderPct = min(100, round(($ordersUsed / $orderLimit) * 100));
                            @endphp
                            <div class="w-full h-2.5 bg-surface border border-line rounded overflow-hidden">
                                <div class="h-full bg-ink" style="width: {{ $orderPct }}%"></div>
                            </div>
                        @endif
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex justify-between text-sm">
                            <span class="text-muted">{{ __('Products') }}</span>
                            <span class="font-medium text-ink tabular-nums">
                                {{ $productLimit !== null ? "{$productCount} / {$productLimit}" : "{$productCount} / ∞" }}
                            </span>
                        </div>
                        @if ($productLimit !== null && $productLimit > 0)
                            @php
                                $productPct = min(100, round(($productCount / $productLimit) * 100));
                            @endphp
                            <div class="w-full h-2.5 bg-surface border border-line rounded overflow-hidden">
                                <div class="h-full bg-ink" style="width: {{ $productPct }}%"></div>
                            </div>
                        @endif
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex justify-between text-sm">
                            <span class="text-muted">{{ __('Team seats') }}</span>
                            <span class="font-medium text-ink tabular-nums">{{ $userCount }} / {{ $userLimit }}</span>
                        </div>
                        @php
                            $userPct = $userLimit > 0 ? min(100, round(($userCount / $userLimit) * 100)) : 100;
                        @endphp
                        <div class="w-full h-2.5 bg-surface border border-line rounded overflow-hidden">
                            <div class="h-full bg-ink" style="width: {{ $userPct }}%"></div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="xl:col-span-6 border border-line rounded-md p-6 space-y-3 text-sm">
                <h2 class="text-lg font-semibold text-ink">{{ __('Shop profile') }}</h2>
                <dl class="divide-y divide-line border-t border-b border-line">
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="text-muted">{{ __('Owner phone') }}</dt>
                        <dd class="font-medium text-ink tabular-nums">{{ $tenant->owner_phone ?? '—' }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="text-muted">{{ __('Address') }}</dt>
                        <dd class="text-ink text-right">{{ $tenant->address ?? '—' }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="text-muted">{{ __('Joined') }}</dt>
                        <dd class="text-ink">{{ $tenant->created_at->format('d M Y') }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="text-muted">{{ __('Subscription ref') }}</dt>
                        <dd class="text-ink tabular-nums">{{ $currentSubscription?->payment_reference ?? '—' }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        <!-- Change plan tab -->
        <section x-show="tab === 'plan'" x-cloak class="max-w-xl border border-line rounded-md p-6 space-y-4">
            <h2 class="text-lg font-semibold text-ink">{{ __('Change plan') }}</h2>
            <p class="text-sm text-muted">{{ __('Cancels the active subscription and activates the selected plan immediately.') }}</p>

            <form method="POST" action="{{ route('admin.tenants.plan', $tenant) }}" class="space-y-4">
                @csrf
                <div>
                    <x-label for="admin-plan-id" :value="__('Select plan')" />
                    <x-select id="admin-plan-id" name="plan_id">
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" @selected($currentPlan && $currentPlan->id === $plan->id)>
                                {{ $plan->name }} (৳ {{ number_format((float) $plan->price_bdt, 0) }})
                            </option>
                        @endforeach
                    </x-select>
                </div>
                <x-button type="submit" :full-mobile="true">{{ __('Update plan') }}</x-button>
            </form>
        </section>

        <!-- Workspace access tab -->
        <section x-show="tab === 'access'" x-cloak class="max-w-xl border border-ink rounded-md p-6 space-y-4">
            <h2 class="text-lg font-semibold text-ink">{{ __('Workspace access') }}</h2>

            @if ($tenant->status === 'active')
                <p class="text-sm text-muted">{{ __('Suspending logs out all users of this shop and prevents login until reactivated.') }}</p>
                <x-button
                    type="button"
                    variant="destructive"
                    @click="$dispatch('open-modal', 'suspend-shop')"
                >
                    {{ __('Suspend shop') }}
                </x-button>

                <x-modal
                    name="suspend-shop"
                    :title="__('Suspend :shop?', ['shop' => $tenant->shop_name])"
                    :description="__('All staff and owner logins for this shop will be blocked right away.')"
                >
                    <form method="POST" action="{{ route('admin.tenants.suspend', $tenant) }}">
                        @csrf
                        <div class="mt-4 flex items-center justify-end gap-3">
                            <x-button type="button" variant="secondary" @click="$dispatch('close')">{{ __('Cancel') }}</x-button>
                            <x-button type="submit" variant="destructive">{{ __('Suspend shop') }}</x-button>
                        </div>
                    </form>
                </x-modal>
            @else
                <p class="text-sm text-muted">{{ __('This shop is currently suspended. Reactivating restores login access immediately.') }}</p>
                <form method="POST" action="{{ route('admin.tenants.reactivate', $tenant) }}">
                    @csrf
                    <x-button type="submit">{{ __('Reactivate shop') }}</x-button>
                </form>
            @endif
        </section>
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_admin_tenant_show_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'admin-tenant-metrics', 'title' => __('tour.admin_tenant_show.metrics_title'), 'body' => __('tour.admin_tenant_show.metrics_body')],
            ['target' => 'admin-tenant-tabs', 'title' => __('tour.admin_tenant_show.tabs_title'), 'body' => __('tour.admin_tenant_show.tabs_body')],
            ['target' => 'admin-tenant-quotas', 'title' => __('tour.admin_tenant_show.quotas_title'), 'body' => __('tour.admin_tenant_show.quotas_body')],
        ]"
    />
</x-app-layout>
