@php
    $initialTab = session('active_tab', request()->query('tab', 'overview'));
    if ($errors->hasAny(['plan_id', 'duration_days'])) {
        $initialTab = 'plan';
    }
    if (! in_array($initialTab, ['overview', 'plan', 'access'], true)) {
        $initialTab = 'overview';
    }
@endphp

<x-app-layout :title="$tenant->shop_name" :subtitle="$tenant->slug">
    <x-slot:actions>
        <x-badge :status="$tenant->status === 'active' ? 'delivered' : 'suspended'" :label="ucfirst($tenant->status)" />
        <x-button variant="secondary" :href="route('admin.tenants.index')">{{ __('Back to shops') }}</x-button>
    </x-slot:actions>

    <div class="space-y-6" x-data="{ tab: @js($initialTab) }">
        <!-- Usage & read-only metrics -->
        <div data-tour="admin-tenant-metrics" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            <div class="app-card">
                <x-stat
                    :label="__('Current plan')"
                    :value="$currentPlan?->name ?? __('None')"
                    :helper="$currentSubscription?->ends_on ? __('Ends :date', ['date' => $currentSubscription->ends_on->format('d M Y')]) : __('No expiry date')"
                />
            </div>
            <div class="app-card">
                <x-stat
                    :label="__('Monthly orders')"
                    :value="$orderLimit !== null ? __(':used / :limit', ['used' => $ordersUsed, 'limit' => $orderLimit]) : __(':used (Unlimited)', ['used' => $ordersUsed])"
                    :helper="__(':total lifetime orders', ['total' => $totalOrders])"
                />
            </div>
            <div class="app-card">
                <x-stat
                    :label="__('Team members')"
                    :value="__(':used / :limit', ['used' => $userCount, 'limit' => $userLimit])"
                    :helper="__(':delivered delivered orders', ['delivered' => $deliveredOrders])"
                />
            </div>
            <div class="app-card-dark">
                <x-stat :dark="true" :label="__('Pending COD')">
                    <x-slot:value><x-money :amount="$pendingCod" /></x-slot:value>
                    <x-slot:helper>{{ __('Awaiting courier settlement') }}</x-slot:helper>
                </x-stat>
            </div>
        </div>

        <div data-tour="admin-tenant-tabs" class="app-tab-bar" role="tablist" aria-label="{{ __('Shop management sections') }}">
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'overview').toString()"
                @click="tab = 'overview'"
                class="app-tab"
                :class="tab === 'overview' ? 'app-tab-on' : 'app-tab-off'"
            >
                {{ __('Overview') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'plan').toString()"
                @click="tab = 'plan'"
                class="app-tab"
                :class="tab === 'plan' ? 'app-tab-on' : 'app-tab-off'"
            >
                {{ __('Change plan') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'access').toString()"
                @click="tab = 'access'"
                class="app-tab"
                :class="tab === 'access' ? 'app-tab-on' : 'app-tab-off'"
            >
                {{ __('Workspace access') }}
            </button>
        </div>

        <!-- Overview tab -->
        <div data-tour="admin-tenant-quotas" x-show="tab === 'overview'" class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <section class="xl:col-span-6 app-card space-y-4">
                <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Quota') }}</span> {{ __('utilization') }}</h2>

                <div class="space-y-4">
                    <div class="space-y-1.5">
                        <div class="flex justify-between text-sm">
                            <span class="text-wizard/70">{{ __('Monthly orders') }}</span>
                            <span class="font-medium text-wizard tabular-nums">
                                {{ $orderLimit !== null ? "{$ordersUsed} / {$orderLimit}" : "{$ordersUsed} / ∞" }}
                            </span>
                        </div>
                        @if ($orderLimit !== null && $orderLimit > 0)
                            @php
                                $orderPct = min(100, round(($ordersUsed / $orderLimit) * 100));
                            @endphp
                            <div class="w-full h-2.5 bg-mist rounded-full overflow-hidden">
                                <div class="h-full rounded-full bg-wizard" style="width: {{ $orderPct }}%"></div>
                            </div>
                        @endif
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex justify-between text-sm">
                            <span class="text-wizard/70">{{ __('Products') }}</span>
                            <span class="font-medium text-wizard tabular-nums">
                                {{ $productLimit !== null ? "{$productCount} / {$productLimit}" : "{$productCount} / ∞" }}
                            </span>
                        </div>
                        @if ($productLimit !== null && $productLimit > 0)
                            @php
                                $productPct = min(100, round(($productCount / $productLimit) * 100));
                            @endphp
                            <div class="w-full h-2.5 bg-mist rounded-full overflow-hidden">
                                <div class="h-full rounded-full bg-lime outline outline-1 outline-wizard" style="width: {{ $productPct }}%"></div>
                            </div>
                        @endif
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex justify-between text-sm">
                            <span class="text-wizard/70">{{ __('Team seats') }}</span>
                            <span class="font-medium text-wizard tabular-nums">{{ $userCount }} / {{ $userLimit }}</span>
                        </div>
                        @php
                            $userPct = $userLimit > 0 ? min(100, round(($userCount / $userLimit) * 100)) : 100;
                        @endphp
                        <div class="w-full h-2.5 bg-mist rounded-full overflow-hidden">
                            <div class="h-full rounded-full bg-wizard" style="width: {{ $userPct }}%"></div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="xl:col-span-6 app-card space-y-3 text-sm">
                <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Shop') }}</span> {{ __('profile') }}</h2>
                <dl class="divide-y divide-wizard/10 border-t border-b border-wizard/10">
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="text-wizard/70">{{ __('Owner phone') }}</dt>
                        <dd class="font-medium text-wizard tabular-nums">{{ $tenant->owner_phone ?? '—' }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="text-wizard/70">{{ __('Address') }}</dt>
                        <dd class="text-wizard text-right">{{ $tenant->address ?? '—' }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="text-wizard/70">{{ __('Joined') }}</dt>
                        <dd class="text-wizard">{{ $tenant->created_at->format('d M Y') }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="text-wizard/70">{{ __('Subscription ref') }}</dt>
                        <dd class="font-mono text-xs text-wizard tabular-nums">{{ $currentSubscription?->payment_reference ?? '—' }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        <!-- Change plan tab -->
        <section x-show="tab === 'plan'" x-cloak class="max-w-xl app-card space-y-4">
            <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Change plan') }}</span></h2>
            <p class="text-sm text-wizard/75">{{ __('Replaces the current plan and any scheduled change immediately. Unused days are forfeited. Admin grants have no cash value.') }}</p>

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
                <div>
                    <x-label for="duration-days" :value="__('Paid plan duration in days (leave blank for one month)')" />
                    <input class="w-full rounded-lg" id="duration-days" name="duration_days" type="number" min="1" max="3650" value="{{ old('duration_days') }}">
                    @error('duration_days') <p>{{ $message }}</p> @enderror
                </div>
                <x-button type="submit" :full-mobile="true">{{ __('Update plan') }}</x-button>
            </form>
        </section>

        <!-- Workspace access tab -->
        <section x-show="tab === 'access'" x-cloak class="max-w-xl app-card space-y-4">
            <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Workspace access') }}</span></h2>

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
