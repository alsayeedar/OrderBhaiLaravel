<x-app-layout :title="__('Platform users')">
    <x-page-header :title="__('Platform users')" :subtitle="__('Read-only directory of shop owners and staff across all workspaces')" />

    <div class="mt-6 space-y-6">
        <div data-tour="admin-users-kpis" class="grid gap-5 sm:grid-cols-3">
            <div class="app-card-dark">
                <x-stat :dark="true" :label="__('Total shop users')" :value="$totalUsers" />
            </div>
            <div class="app-card">
                <x-stat :label="__('Shop owners')" :value="$ownersCount" />
            </div>
            <div class="app-card">
                <x-stat :label="__('Managers, staff & packers')" :value="$teamStaffCount" />
            </div>
        </div>

        <form data-tour="admin-users-filters" method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
            <div class="flex-1 max-w-sm">
                <x-label for="user-search" :value="__('Search')" />
                <x-input id="user-search" name="search" type="search" :value="$search" placeholder="{{ __('Name, email, or shop') }}" />
            </div>
            <div>
                <x-label for="user-role" :value="__('Role')" />
                <x-select id="user-role" name="role" class="w-40">
                    <option value="all" @selected($activeRole === 'all')>{{ __('All roles') }}</option>
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption->value }}" @selected($activeRole === $roleOption->value)>
                            {{ $roleOption->label() }}
                        </option>
                    @endforeach
                </x-select>
            </div>
            <div class="flex gap-2">
                <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
                @if ($search !== '' || $activeRole !== 'all')
                    <x-button variant="tertiary" :href="route('admin.users.index')">{{ __('Clear') }}</x-button>
                @endif
            </div>
        </form>

        @if ($users->isEmpty())
            <x-empty-state :message="__('No users match this filter.')" />
        @else
            <div class="app-card space-y-5">
            <div class="hidden sm:block">
                <x-table :headers="[__('User'), __('Email'), __('Role'), __('Shop'), __('Shop status'), __('Joined')]">
                    @foreach ($users as $user)
                        <tr class="h-[52px] hover:bg-mist/40">
                            <td class="py-3 px-2 font-medium text-wizard">{{ $user->name }}</td>
                            <td class="py-3 px-2 text-wizard/70">{{ $user->email }}</td>
                            <td class="py-3 px-2">{{ $user->role?->label() ?? '—' }}</td>
                            <td class="py-3 px-2">
                                @if ($user->tenant)
                                    <a href="{{ route('admin.tenants.show', $user->tenant) }}" class="underline underline-offset-4">
                                        {{ $user->tenant->shop_name }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="py-3 px-2">
                                @if ($user->tenant)
                                    <x-badge :status="$user->tenant->status === 'active' ? 'delivered' : 'suspended'" :label="ucfirst($user->tenant->status)" />
                                @endif
                            </td>
                            <td class="py-3 px-2 font-mono text-xs text-wizard/65 whitespace-nowrap">{{ $user->created_at->format('d M Y') }}</td>
                        </tr>
                    @endforeach
                </x-table>
            </div>

            <div class="sm:hidden divide-y divide-wizard/10">
                @foreach ($users as $user)
                    <div class="py-4 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-wizard">{{ $user->name }}</span>
                            <span class="font-mono text-xs text-wizard/65">{{ $user->role?->label() }}</span>
                        </div>
                        <p class="text-xs text-wizard/65">{{ $user->email }}</p>
                        @if ($user->tenant)
                            <p class="text-xs text-wizard">{{ $user->tenant->shop_name }} ({{ ucfirst($user->tenant->status) }})</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <div>
                {{ $users->links() }}
            </div>
            </div>
        @endif
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_admin_users_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'admin-users-kpis', 'title' => __('tour.admin_users.kpis_title'), 'body' => __('tour.admin_users.kpis_body')],
            ['target' => 'admin-users-filters', 'title' => __('tour.admin_users.filters_title'), 'body' => __('tour.admin_users.filters_body')],
        ]"
    />
</x-app-layout>
