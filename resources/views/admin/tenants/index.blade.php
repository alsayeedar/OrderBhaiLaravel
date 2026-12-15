<x-app-layout :title="__('Shops')">
    <x-page-header :title="__('Shops')" :subtitle="__('Search, filter, and manage seller workspaces')">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('admin.dashboard')">{{ __('Platform overview') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-6">
        <!-- Search & filters -->
        <form data-tour="admin-tenants-filters" method="GET" action="{{ route('admin.tenants.index') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="flex-1 max-w-sm">
                <x-label for="tenant-search" :value="__('Search')" />
                <x-input id="tenant-search" name="search" type="search" :value="$search" placeholder="{{ __('Shop name, slug, or phone') }}" />
            </div>

            <div>
                <x-label for="tenant-status" :value="__('Status')" />
                <x-select id="tenant-status" name="status" class="w-40">
                    <option value="all" @selected($activeStatus === 'all')>{{ __('All statuses') }}</option>
                    <option value="active" @selected($activeStatus === 'active')>{{ __('Active') }}</option>
                    <option value="suspended" @selected($activeStatus === 'suspended')>{{ __('Suspended') }}</option>
                </x-select>
            </div>

            <div>
                <x-label for="tenant-plan" :value="__('Plan')" />
                <x-select id="tenant-plan" name="plan" class="w-40">
                    <option value="all" @selected($activePlan === 'all')>{{ __('All plans') }}</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->slug }}" @selected($activePlan === $plan->slug)>{{ $plan->name }}</option>
                    @endforeach
                </x-select>
            </div>

            <div class="flex gap-2">
                <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
                @if ($search !== '' || $activeStatus !== 'all' || $activePlan !== 'all')
                    <x-button variant="tertiary" :href="route('admin.tenants.index')">{{ __('Clear') }}</x-button>
                @endif
            </div>
        </form>

        @if ($tenants->isEmpty())
            <x-empty-state :message="__('No shops match this filter.')" />
        @else
            <div data-tour="admin-tenants-list" class="app-card space-y-5">
            <div class="hidden sm:block">
                <x-table :headers="[
                    __('Shop'),
                    __('Plan'),
                    ['label' => __('Month orders'), 'align' => 'right'],
                    ['label' => __('Total orders'), 'align' => 'right'],
                    ['label' => __('Users'), 'align' => 'right'],
                    __('Status'),
                    __('Joined'),
                    __('Action'),
                ]">
                    @foreach ($tenants as $tenant)
                        <tr class="h-[52px] hover:bg-mist/40">
                            <td class="py-3 px-2 font-medium text-wizard">
                                <a href="{{ route('admin.tenants.show', $tenant) }}" class="underline underline-offset-4">
                                    {{ $tenant->shop_name }}
                                </a>
                                <div class="font-mono text-xs text-wizard/60">{{ $tenant->slug }} @if($tenant->owner_phone) &middot; {{ $tenant->owner_phone }} @endif</div>
                            </td>
                            <td class="py-3 px-2">
                                <span class="badge badge-confirmed">{{ $tenant->currentPlan()?->name ?? __('None') }}</span>
                            </td>
                            <td class="py-3 px-2 text-right tabular-nums">{{ $tenant->month_orders_count }}</td>
                            <td class="py-3 px-2 text-right tabular-nums text-wizard/70">{{ $tenant->orders_count }}</td>
                            <td class="py-3 px-2 text-right tabular-nums">{{ $tenant->users_count }}</td>
                            <td class="py-3 px-2">
                                <x-badge :status="$tenant->status === 'active' ? 'delivered' : 'suspended'" :label="ucfirst($tenant->status)" />
                            </td>
                            <td class="py-3 px-2 font-mono text-xs text-wizard/65 whitespace-nowrap">{{ $tenant->created_at->format('d M Y') }}</td>
                            <td class="py-3 px-2">
                                <a href="{{ route('admin.tenants.show', $tenant) }}" class="btn-tertiary min-h-0">{{ __('Manage') }}</a>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            </div>

            <div class="sm:hidden divide-y divide-wizard/10">
                @foreach ($tenants as $tenant)
                    <a href="{{ route('admin.tenants.show', $tenant) }}" class="block py-4 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-wizard">{{ $tenant->shop_name }}</span>
                            <x-badge :status="$tenant->status === 'active' ? 'delivered' : 'suspended'" :label="ucfirst($tenant->status)" />
                        </div>
                        <p class="text-sm text-wizard/70">
                            {{ $tenant->currentPlan()?->name ?? __('None') }} &middot; {{ $tenant->month_orders_count }} {{ __('this month') }} &middot; {{ $tenant->users_count }} {{ __('users') }}
                        </p>
                    </a>
                @endforeach
            </div>

            <div>
                {{ $tenants->links() }}
            </div>
            </div>
        @endif
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_admin_tenants_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'admin-tenants-filters', 'title' => __('tour.admin_tenants.filters_title'), 'body' => __('tour.admin_tenants.filters_body')],
            ['target' => 'admin-tenants-list', 'title' => __('tour.admin_tenants.list_title'), 'body' => __('tour.admin_tenants.list_body')],
        ]"
    />
</x-app-layout>
