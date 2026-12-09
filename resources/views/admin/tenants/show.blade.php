<x-app-layout :title="$tenant->shop_name">
    <x-page-header :title="$tenant->shop_name" :subtitle="$tenant->slug">
        <x-slot:actions>
            <x-badge :status="$tenant->status === 'active' ? 'confirmed' : 'returned'" :label="ucfirst($tenant->status)" />
            <x-button variant="secondary" :href="route('admin.tenants.index')">{{ __('Back to shops') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-8 max-w-2xl">
        <div class="grid grid-cols-1 sm:grid-cols-3 border-b border-line divide-y sm:divide-y-0 sm:divide-x divide-line">
            <div class="sm:pr-4 py-2">
                <x-stat :label="__('Current plan')" :value="$currentPlan?->name ?? __('None')" />
            </div>
            <div class="sm:px-4 py-2">
                <x-stat
                    :label="__('Monthly orders')"
                    :value="$orderLimit !== null ? __(':used / :limit', ['used' => $ordersUsed, 'limit' => $orderLimit]) : __(':used (Unlimited)', ['used' => $ordersUsed])"
                />
            </div>
            <div class="sm:pl-4 py-2">
                <x-stat :label="__('Users / Total orders')" :value="__(':users / :orders', ['users' => $userCount, 'orders' => $totalOrders])" />
            </div>
        </div>

        <section class="pb-6 border-b border-line space-y-2 text-sm">
            <h2 class="text-xl font-semibold text-ink">{{ __('Shop details') }}</h2>
            <p><span class="text-muted">{{ __('Phone:') }}</span> {{ $tenant->owner_phone ?? '—' }}</p>
            <p><span class="text-muted">{{ __('Address:') }}</span> {{ $tenant->address ?? '—' }}</p>
            <p><span class="text-muted">{{ __('Created:') }}</span> {{ $tenant->created_at->format('d M Y') }}</p>
        </section>

        <section class="pb-6 border-b border-line space-y-4">
            <h2 class="text-xl font-semibold text-ink">{{ __('Change plan') }}</h2>

            <form method="POST" action="{{ route('admin.tenants.plan', $tenant) }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
                @csrf
                <div class="flex-1">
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

        <section class="space-y-4">
            <h2 class="text-xl font-semibold text-ink">{{ __('Shop status') }}</h2>

            @if ($tenant->status === 'active')
                <p class="text-sm text-muted">{{ __('Suspending logs out all users of this shop and prevents login.') }}</p>
                <form method="POST" action="{{ route('admin.tenants.suspend', $tenant) }}">
                    @csrf
                    <x-button type="submit" variant="destructive">{{ __('Suspend shop') }}</x-button>
                </form>
            @else
                <p class="text-sm text-muted">{{ __('Reactivating allows this shop\'s users to log in again.') }}</p>
                <form method="POST" action="{{ route('admin.tenants.reactivate', $tenant) }}">
                    @csrf
                    <x-button type="submit">{{ __('Reactivate shop') }}</x-button>
                </form>
            @endif
        </section>
    </div>
</x-app-layout>
