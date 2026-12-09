<x-app-layout :title="$tenant->shop_name">
    <x-page-header :title="$tenant->shop_name" :subtitle="$tenant->slug">
        <x-slot:actions>
            <x-badge :status="$tenant->status === 'active' ? 'confirmed' : 'returned'" :label="ucfirst($tenant->status)" />
            <x-button variant="secondary" :href="route('admin.tenants.index')">{{ __('Back to shops') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-8">
        <!-- Usage & read-only metrics -->
        <div class="grid grid-cols-2 xl:grid-cols-4 border border-line divide-y xl:divide-y-0 xl:divide-x divide-line">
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

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <!-- Left: Profile & quota bars -->
            <div class="xl:col-span-7 space-y-6">
                <section class="border border-line p-6 space-y-4">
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
                                <div class="w-full h-2.5 bg-surface border border-line overflow-hidden">
                                    <div class="h-full bg-ink" style="width: {{ $orderPct }}%"></div>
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
                            <div class="w-full h-2.5 bg-surface border border-line overflow-hidden">
                                <div class="h-full bg-ink" style="width: {{ $userPct }}%"></div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="border border-line p-6 space-y-3 text-sm">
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

            <!-- Right: Plan override & Suspension controls -->
            <div class="xl:col-span-5 space-y-6">
                <section class="border border-line p-6 space-y-4">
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
                        <x-button type="submit" class="w-full">{{ __('Update plan') }}</x-button>
                    </form>
                </section>

                <section class="border border-ink p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-ink">{{ __('Workspace access') }}</h2>

                    @if ($tenant->status === 'active')
                        <p class="text-sm text-muted">{{ __('Suspending logs out all users of this shop and prevents login until reactivated.') }}</p>
                        <x-button
                            type="button"
                            variant="destructive"
                            class="w-full"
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
                            <x-button type="submit" class="w-full">{{ __('Reactivate shop') }}</x-button>
                        </form>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
