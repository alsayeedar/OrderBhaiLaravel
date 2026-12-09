<x-app-layout :title="__('Shops')">
    <x-page-header :title="__('Shops')" :subtitle="__('All registered seller workspaces')">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('admin.dashboard')">{{ __('Platform overview') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-6">
        <div class="hidden sm:block">
            <x-table :headers="[
                __('Shop'),
                __('Plan'),
                ['label' => __('Orders'), 'align' => 'right'],
                ['label' => __('Users'), 'align' => 'right'],
                __('Status'),
                __('Created'),
                __('Action'),
            ]">
                @foreach ($tenants as $tenant)
                    <tr class="h-[52px] hover:bg-surface">
                        <td class="py-3 px-2 font-medium text-ink">
                            <a href="{{ route('admin.tenants.show', $tenant) }}" class="underline underline-offset-[3px]">
                                {{ $tenant->shop_name }}
                            </a>
                            <div class="text-xs text-muted">{{ $tenant->slug }}</div>
                        </td>
                        <td class="py-3 px-2">{{ $tenant->currentPlan()?->name ?? __('None') }}</td>
                        <td class="py-3 px-2 text-right tabular-nums">{{ $tenant->orders_count }}</td>
                        <td class="py-3 px-2 text-right tabular-nums">{{ $tenant->users_count }}</td>
                        <td class="py-3 px-2">
                            <x-badge :status="$tenant->status === 'active' ? 'confirmed' : 'returned'" :label="ucfirst($tenant->status)" />
                        </td>
                        <td class="py-3 px-2 text-muted">{{ $tenant->created_at->format('d M Y') }}</td>
                        <td class="py-3 px-2">
                            <a href="{{ route('admin.tenants.show', $tenant) }}" class="btn-tertiary">{{ __('Manage') }}</a>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>

        <div class="sm:hidden divide-y divide-line border-t border-b border-line">
            @foreach ($tenants as $tenant)
                <a href="{{ route('admin.tenants.show', $tenant) }}" class="block py-4 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold text-ink">{{ $tenant->shop_name }}</span>
                        <span class="text-xs font-medium text-ink">{{ ucfirst($tenant->status) }}</span>
                    </div>
                    <p class="text-sm text-muted">
                        {{ $tenant->currentPlan()?->name ?? __('None') }} &middot; {{ $tenant->orders_count }} {{ __('orders') }} &middot; {{ $tenant->users_count }} {{ __('users') }}
                    </p>
                </a>
            @endforeach
        </div>

        <div>
            {{ $tenants->links() }}
        </div>
    </div>
</x-app-layout>
