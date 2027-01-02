<x-app-layout :title="__('Customers')">
    <x-slot:actions>
        <x-button :href="route('customers.create')" :full-mobile="true" data-tour="customers-new">+ {{ __('New customer') }}</x-button>
    </x-slot:actions>

    <div class="space-y-6">
        <form data-tour="customers-search" method="GET" action="{{ route('customers.index') }}" class="flex flex-col sm:flex-row gap-3 max-w-md">
            <label for="customer-search" class="sr-only">{{ __('Search customers') }}</label>
            <x-input id="customer-search" name="search" type="search" :value="$search" placeholder="{{ __('Search by name or phone') }}" />
            <div class="flex gap-2">
                <x-button type="submit" variant="secondary">{{ __('Search') }}</x-button>
                @if ($search !== '')
                    <x-button variant="tertiary" :href="route('customers.index')">{{ __('Clear') }}</x-button>
                @endif
            </div>
        </form>

        @if ($customers->isEmpty())
            <x-empty-state :message="$search !== '' ? __('No customers match your search.') : __('No customers yet. Customers are saved automatically when you create an order.')">
                @if ($search === '')
                    <x-slot:actions>
                        <x-button :href="route('customers.create')">{{ __('New customer') }}</x-button>
                    </x-slot:actions>
                @endif
            </x-empty-state>
        @else
            <div data-tour="customers-list" class="app-card space-y-5">
            <!-- Desktop table -->
            <div class="hidden sm:block">
                <x-table :headers="[
                    __('Name'),
                    __('Phone'),
                    __('Address'),
                    ['label' => __('Orders'), 'align' => 'right'],
                    ['label' => __('Returns'), 'align' => 'right'],
                    __('Actions'),
                ]">
                    @foreach ($customers as $customer)
                        <tr class="h-[52px] hover:bg-mist/40">
                            <td class="py-3 px-2 font-medium text-wizard">
                                {{ $customer->name }}
                                @if ($customer->isHighRisk())
                                    <x-badge status="risk" :label="__('High risk')" class="ml-2" />
                                @endif
                            </td>
                            <td class="py-3 px-2 font-mono text-xs tabular-nums">{{ $customer->phone }}</td>
                            <td class="py-3 px-2 text-wizard/70 max-w-xs truncate">{{ $customer->address }}</td>
                            <td class="py-3 px-2 text-right tabular-nums">{{ $customer->orders_count }}</td>
                            <td class="py-3 px-2 text-right tabular-nums">{{ $customer->returned_count }}</td>
                            <td class="py-3 px-2">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route('customers.show', $customer) }}" class="btn-tertiary">{{ __('View') }}</a>
                                    <a href="{{ route('customers.edit', $customer) }}" class="btn-tertiary">{{ __('Edit') }}</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            </div>

            <!-- Mobile stacked blocks -->
            <div class="sm:hidden divide-y divide-wizard/10">
                @foreach ($customers as $customer)
                    <div class="py-4 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium text-wizard">
                                {{ $customer->name }}
                                @if ($customer->isHighRisk())
                                    <x-badge status="risk" :label="__('High risk')" class="ml-1" />
                                @endif
                            </span>
                            <span class="font-mono text-xs tabular-nums">{{ $customer->phone }}</span>
                        </div>
                        <p class="text-sm text-wizard/75">{{ $customer->address }}</p>
                        <div class="flex flex-wrap items-center justify-between gap-2 font-mono text-xs text-wizard/65">
                            <span>{{ __('Orders: :orders · Returns: :returns', ['orders' => $customer->orders_count, 'returns' => $customer->returned_count]) }}</span>
                            <div class="flex items-center gap-3">
                                <a href="{{ route('customers.show', $customer) }}" class="btn-tertiary">{{ __('View') }}</a>
                                <a href="{{ route('customers.edit', $customer) }}" class="btn-tertiary">{{ __('Edit') }}</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div>
                {{ $customers->links() }}
            </div>
            </div>
        @endif
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_customers_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'customers-search', 'title' => __('tour.customers.search_title'), 'body' => __('tour.customers.search_body')],
            ['target' => 'customers-list', 'title' => __('tour.customers.list_title'), 'body' => __('tour.customers.list_body')],
            ['target' => 'customers-new', 'title' => __('tour.customers.new_title'), 'body' => __('tour.customers.new_body')],
        ]"
    />
</x-app-layout>
