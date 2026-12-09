<x-app-layout :title="__('Platform Admin')">
    <x-page-header :title="__('Platform Admin')" :subtitle="__('Platform-wide shops, orders, and subscriptions')">
        <x-slot:actions>
            <x-button :href="route('admin.tenants.index')">{{ __('Manage shops') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-8">
        <div class="grid grid-cols-2 lg:grid-cols-4 border-b border-line divide-y lg:divide-y-0 lg:divide-x divide-line">
            <div class="pr-4 py-2">
                <x-stat :label="__('Total shops')" :value="$totalTenants" />
            </div>
            <div class="pl-4 lg:px-4 py-2">
                <x-stat :label="__('Active shops')" :value="$activeTenants" />
            </div>
            <div class="pr-4 lg:px-4 py-2">
                <x-stat :label="__('Orders this month')" :value="$ordersThisMonth" />
            </div>
            <div class="pl-4 lg:pl-4 py-2">
                <x-stat :label="__('Est. monthly revenue')">
                    <x-slot:value><x-money :amount="$estimatedMonthlyRevenue" /></x-slot:value>
                </x-stat>
            </div>
        </div>

        <section class="space-y-4">
            <h2 class="text-xl font-semibold text-ink">{{ __('Active subscriptions by plan') }}</h2>
            <x-table :headers="[__('Plan'), ['label' => __('Price'), 'align' => 'right'], ['label' => __('Active shops'), 'align' => 'right']]">
                @foreach ($planBreakdown as $plan)
                    <tr class="h-[52px]">
                        <td class="py-3 px-2 font-medium text-ink">{{ $plan->name }}</td>
                        <td class="py-3 px-2 text-right"><x-money :amount="$plan->price_bdt" /></td>
                        <td class="py-3 px-2 text-right tabular-nums">{{ $plan->active_count }}</td>
                    </tr>
                @endforeach
            </x-table>
        </section>
    </div>
</x-app-layout>
