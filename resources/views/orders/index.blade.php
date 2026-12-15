<x-app-layout :title="__('Orders')">
    <x-page-header :title="__('Orders')">
        @can('create', \App\Models\Order::class)
            <x-slot:actions>
                @if (auth()->user()->hasRole(\App\Enums\UserRole::Owner, \App\Enums\UserRole::Manager) && app(\App\Services\PlanLimiter::class)->hasFeature(auth()->user()->tenant, 'courier'))
                    <x-button variant="secondary" :href="route('orders.batch')">{{ __('Bulk dispatch') }}</x-button>
                @endif
                <x-button :href="route('orders.create')" :full-mobile="true">{{ __('New order') }}</x-button>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <div class="mt-6 space-y-6">
        <!-- Status tabs -->
        <nav data-tour="orders-tabs" class="app-tab-bar" aria-label="{{ __('Order status filter') }}">
            <a
                href="{{ route('orders.index', array_filter(['search' => $search])) }}"
                class="app-tab {{ $activeStatus === 'all' ? 'app-tab-on' : 'app-tab-off' }}"
            >
                {{ __('All') }} ({{ $totalCount }})
            </a>

            @foreach ($statuses as $statusOption)
                @php
                    $count = (int) ($countsByStatus[$statusOption->value] ?? 0);
                @endphp
                <a
                    href="{{ route('orders.index', array_filter(['status' => $statusOption->value, 'search' => $search])) }}"
                    class="app-tab {{ $activeStatus === $statusOption->value ? 'app-tab-on' : 'app-tab-off' }}"
                >
                    {{ __($statusOption->label()) }} ({{ $count }})
                </a>
            @endforeach
        </nav>

        <!-- Search -->
        <form data-tour="orders-search" method="GET" action="{{ route('orders.index') }}" class="flex flex-col sm:flex-row gap-3 max-w-md">
            @if ($activeStatus !== 'all')
                <input type="hidden" name="status" value="{{ $activeStatus }}">
            @endif
            <label for="order-search" class="sr-only">{{ __('Search orders') }}</label>
            <x-input id="order-search" name="search" type="search" :value="$search" placeholder="{{ __('Search order #, customer, or phone') }}" />
            <div class="flex gap-2">
                <x-button type="submit" variant="secondary">{{ __('Search') }}</x-button>
                @if ($search !== '')
                    <x-button variant="tertiary" :href="route('orders.index', $activeStatus !== 'all' ? ['status' => $activeStatus] : [])">{{ __('Clear') }}</x-button>
                @endif
            </div>
        </form>

        @if ($orders->isEmpty())
            <x-empty-state :message="$search !== '' || $activeStatus !== 'all' ? __('No orders match this filter.') : __('No orders yet. Create your first order.')">
                @if ($search === '' && $activeStatus === 'all' && auth()->user()->can('create', \App\Models\Order::class))
                    <x-slot:actions>
                        <x-button :href="route('orders.create')">{{ __('New order') }}</x-button>
                    </x-slot:actions>
                @endif
            </x-empty-state>
        @else
            <div data-tour="orders-list" class="app-card space-y-5">
            <!-- Desktop table -->
            <div class="hidden sm:block">
                <x-table :headers="[
                    __('Order'),
                    __('Customer'),
                    ['label' => __('Items'), 'align' => 'right'],
                    ['label' => __('Total'), 'align' => 'right'],
                    ['label' => __('COD'), 'align' => 'right'],
                    __('Status'),
                    __('Date'),
                ]">
                    @foreach ($orders as $order)
                        <tr class="h-[52px] hover:bg-mist/40">
                            <td class="py-3 px-2 font-medium text-wizard">
                                <a href="{{ route('orders.show', $order) }}" class="underline underline-offset-4 hover:font-semibold">
                                    {{ $order->order_number }}
                                </a>
                                @if ($order->isStorefront())
                                    <x-badge status="confirmed" :label="__('Storefront')" class="ml-2" />
                                @endif
                            </td>
                            <td class="py-3 px-2">
                                <div class="text-wizard">{{ $order->customer->name }}</div>
                                <div class="font-mono text-xs text-wizard/65 tabular-nums">{{ $order->customer->phone }}</div>
                            </td>
                            <td class="py-3 px-2 text-right tabular-nums">{{ (int) ($order->items_sum_quantity ?? 0) }}</td>
                            <td class="py-3 px-2 text-right"><x-money :amount="$order->total_amount" /></td>
                            <td class="py-3 px-2 text-right font-medium"><x-money :amount="$order->cod_amount" /></td>
                            <td class="py-3 px-2"><x-badge :status="$order->status" /></td>
                            <td class="py-3 px-2 font-mono text-xs text-wizard/65 whitespace-nowrap">{{ $order->created_at->format('d M Y') }}</td>
                        </tr>
                    @endforeach
                </x-table>
            </div>

            <!-- Mobile stacked blocks -->
            <div class="sm:hidden divide-y divide-wizard/10">
                @foreach ($orders as $order)
                    <a href="{{ route('orders.show', $order) }}" class="block py-4 space-y-1.5 hover:bg-mist/40">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-wizard">
                                {{ $order->order_number }}
                                @if ($order->isStorefront())
                                    <x-badge status="confirmed" :label="__('Storefront')" class="ml-1" />
                                @endif
                            </span>
                            <x-badge :status="$order->status" />
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-wizard">{{ $order->customer->name }}</span>
                            <span class="font-mono text-xs text-wizard/65 tabular-nums">{{ $order->customer->phone }}</span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-mono text-xs text-wizard/65">{{ $order->created_at->format('d M Y') }}</span>
                            <span class="font-medium text-wizard">
                                {{ __('COD:') }} <x-money :amount="$order->cod_amount" />
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>

            <div>
                {{ $orders->links() }}
            </div>
            </div>
        @endif
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_orders_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'orders-tabs', 'title' => __('tour.orders.tabs_title'), 'body' => __('tour.orders.tabs_body')],
            ['target' => 'orders-search', 'title' => __('tour.orders.search_title'), 'body' => __('tour.orders.search_body')],
            ['target' => 'orders-list', 'title' => __('tour.orders.list_title'), 'body' => __('tour.orders.list_body')],
        ]"
    />
</x-app-layout>
