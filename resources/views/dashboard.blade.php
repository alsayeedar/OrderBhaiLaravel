@php
    $tourUser = auth()->user();
    $isOwnerOrManager = $tourUser->hasRole('owner', 'manager') && isset($metrics);
    $storeTourSteps = $isOwnerOrManager
        ? [
            ['target' => 'store-kpis', 'title' => __('tour.store.owner_kpis_title'), 'body' => __('tour.store.owner_kpis_body')],
            ['target' => 'store-pipeline', 'title' => __('tour.store.pipeline_title'), 'body' => __('tour.store.pipeline_body')],
            ['target' => 'store-new-order', 'title' => __('tour.store.new_order_title'), 'body' => __('tour.store.new_order_body')],
            ['target' => 'store-cod', 'title' => __('tour.store.cod_title'), 'body' => __('tour.store.cod_body')],
            ['target' => 'store-alerts', 'title' => __('tour.store.alerts_title'), 'body' => __('tour.store.alerts_body')],
        ]
        : [
            ['target' => 'staff-queue', 'title' => __('tour.store.staff_queue_title'), 'body' => __('tour.store.staff_queue_body')],
            ['target' => 'staff-pack', 'title' => __('tour.store.staff_pack_title'), 'body' => __('tour.store.staff_pack_body')],
            ['target' => 'store-new-order', 'title' => __('tour.store.new_order_title'), 'body' => __('tour.store.new_order_body')],
        ];
@endphp

<x-app-layout :title="__('Dashboard')">
    <x-page-header
        :title="__('Dashboard')"
        :subtitle="$tenant ? __(':shop · :plan plan', ['shop' => $tenant->shop_name, 'plan' => $plan?->name ?? 'Free']) : null"
    >
        <x-slot:actions>
            <x-button type="button" variant="secondary" x-data @click="$dispatch('start-product-tour')">
                {{ __('tour.button') }}
            </x-button>
            @if (auth()->user()->hasRole('owner', 'manager'))
                <x-button variant="secondary" :href="route('cod.index')" data-tour="store-cod">{{ __('COD reconciliation') }}</x-button>
            @endif
            @can('create', \App\Models\Order::class)
                <x-button :href="route('orders.create')" :full-mobile="true" data-tour="store-new-order">{{ __('New order') }}</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-8">
        @if (auth()->user()->hasRole('owner', 'manager') && isset($metrics))
            <!-- 4 Headline KPI cells -->
            <div data-tour="store-kpis" class="grid grid-cols-2 xl:grid-cols-4 border border-line rounded-md overflow-hidden divide-y xl:divide-y-0 xl:divide-x divide-line bg-paper">
                <div class="p-5">
                    <x-stat
                        :label="__('Orders today')"
                        :value="$metrics['ordersToday']"
                        :helper="__(':total total orders', ['total' => $metrics['totalOrders']])"
                    />
                </div>
                <div class="p-5 border-l border-line xl:border-l-0">
                    <x-stat
                        :label="__('Sales this month')"
                        :helper="__('Delivered orders in :month', ['month' => now('Asia/Dhaka')->format('M')])"
                    >
                        <x-slot:value><x-money :amount="$metrics['salesThisMonth']" /></x-slot:value>
                    </x-stat>
                </div>
                <div class="p-5">
                    <x-stat
                        :label="__('Pending COD')"
                        :helper="$metrics['agedCodCount'] > 0 ? __(':count aged > 7 days', ['count' => $metrics['agedCodCount']]) : __('All settlements on track')"
                    >
                        <x-slot:value><x-money :amount="$metrics['pendingCod']" /></x-slot:value>
                    </x-stat>
                </div>
                <div class="p-5 border-l border-line xl:border-l-0">
                    <x-stat
                        :label="__('Low stock')"
                        :value="$metrics['lowStockCount']"
                        :helper="__('Active products at or below threshold')"
                    />
                </div>
            </div>

            <!-- Order pipeline & 30-day delivery health -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                <section data-tour="store-pipeline" class="xl:col-span-7 border border-line rounded-md p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold text-ink">{{ __('Order pipeline') }}</h2>
                        <a href="{{ route('orders.index') }}" class="btn-tertiary min-h-0">{{ __('View all') }}</a>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                        @foreach (\App\Enums\OrderStatus::cases() as $statusCase)
                            @php
                                $count = $metrics['statusCounts'][$statusCase->value] ?? 0;
                            @endphp
                            <a
                                href="{{ route('orders.index', ['status' => $statusCase->value]) }}"
                                class="border border-line rounded-md p-3 hover:border-ink hover:bg-surface transition-colors duration-120 block"
                            >
                                <p class="text-xs text-muted">{{ __($statusCase->label()) }}</p>
                                <p class="mt-1 text-2xl font-semibold text-ink tabular-nums">{{ $count }}</p>
                            </a>
                        @endforeach
                    </div>
                </section>

                <section class="xl:col-span-5 border border-line rounded-md p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-ink">{{ __('Delivery performance (30 days)') }}</h2>

                    @if ($metrics['deliverySuccessRate'] !== null)
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <p class="text-xs font-medium text-muted">{{ __('Delivery success rate') }}</p>
                                    <p class="mt-1 text-2xl font-semibold text-ink tabular-nums">{{ $metrics['deliverySuccessRate'] }}%</p>
                                    <p class="text-xs text-muted">{{ __(':count delivered', ['count' => $metrics['delivered30']]) }}</p>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-muted">{{ __('Return rate') }}</p>
                                    <p class="mt-1 text-2xl font-semibold text-ink tabular-nums">{{ $metrics['returnRate'] }}%</p>
                                    <p class="text-xs text-muted">{{ __(':count returned', ['count' => $metrics['returned30']]) }}</p>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <div class="w-full h-2.5 bg-surface border border-line rounded overflow-hidden">
                                    <div class="h-full bg-ink" style="width: {{ $metrics['deliverySuccessRate'] }}%"></div>
                                </div>
                                <p class="text-xs text-muted">
                                    {{ __('Share of completed parcels delivered vs. returned over the last 30 days.') }}
                                </p>
                            </div>
                        </div>
                    @else
                        <div class="py-4 text-sm text-muted">
                            {{ __('No data yet. Delivery and return rates appear once shipped orders complete.') }}
                        </div>
                    @endif
                </section>
            </div>

            <!-- 14-day chart + Top products -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                <section class="xl:col-span-8 border border-line rounded-md p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold text-ink">{{ __('Orders in the last 14 days') }}</h2>
                        @if (! $canViewReports && auth()->user()->isOwner())
                            <a href="{{ route('billing.index') }}" class="btn-tertiary min-h-0">{{ __('Upgrade to Pro') }}</a>
                        @endif
                    </div>

                    @if ($canViewReports)
                        <div class="h-60 w-full">
                            <canvas id="orders-14d-chart" aria-label="{{ __('Orders per day chart') }}" role="img"></canvas>
                        </div>
                        <script>
                            document.addEventListener('DOMContentLoaded', function () {
                                const canvas = document.getElementById('orders-14d-chart');
                                if (!canvas || typeof window.Chart === 'undefined') return;

                                new window.Chart(canvas.getContext('2d'), {
                                    type: 'bar',
                                    data: {
                                        labels: @json($metrics['ordersPerDay']['labels']),
                                        datasets: [{
                                            data: @json($metrics['ordersPerDay']['counts']),
                                            backgroundColor: '#000000',
                                            borderRadius: 0,
                                            borderWidth: 0,
                                        }],
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        animation: false,
                                        plugins: {
                                            legend: { display: false },
                                        },
                                        scales: {
                                            x: {
                                                grid: { display: false },
                                                ticks: { color: '#5c5c5c', font: { size: 12 } },
                                            },
                                            y: {
                                                beginAtZero: true,
                                                ticks: {
                                                    stepSize: 1,
                                                    precision: 0,
                                                    color: '#5c5c5c',
                                                    font: { size: 12 },
                                                },
                                                grid: { color: '#e0e0e0' },
                                            },
                                        },
                                    },
                                });
                            });
                        </script>
                    @else
                        <x-notice>
                            <span class="font-medium">{{ __('Reports are included on the Pro plan.') }}</span>
                            {{ __('Upgrade to Pro to unlock the 14-day orders chart and top products breakdown.') }}
                            @if (auth()->user()->isOwner())
                                <a href="{{ route('billing.index') }}" class="underline underline-offset-[3px] font-medium ml-1">
                                    {{ __('View plans') }}
                                </a>
                            @endif
                        </x-notice>
                    @endif
                </section>

                <section class="xl:col-span-4 border border-line rounded-md p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-ink">{{ __('Top products (30 days)') }}</h2>

                    @if ($canViewReports)
                        @if ($metrics['topProducts']->isEmpty())
                            <x-empty-state :message="__('No delivered orders in the last 30 days.')" />
                        @else
                            <ul class="divide-y divide-line border-t border-b border-line">
                                @foreach ($metrics['topProducts'] as $index => $item)
                                    <li class="py-3 flex items-center justify-between gap-4 text-sm">
                                        <span class="font-medium text-ink">
                                            <span class="text-muted mr-2 tabular-nums">{{ $index + 1 }}.</span>{{ $item->product_name }}
                                        </span>
                                        <span class="tabular-nums text-muted">{{ __(':qty sold', ['qty' => $item->total_qty]) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @else
                        <x-notice>
                            {{ __('Top products by quantity sold require the Pro plan.') }}
                        </x-notice>
                    @endif
                </section>
            </div>

            <!-- Operational tables: Recent orders + Attention panels -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                <section class="xl:col-span-7 border border-line rounded-md p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-semibold text-ink">{{ __('Recent orders') }}</h2>
                        <a href="{{ route('orders.index') }}" class="btn-tertiary min-h-0">{{ __('All orders') }}</a>
                    </div>

                    @if ($metrics['recentOrders']->isEmpty())
                        <x-empty-state :message="__('No orders yet. Create your first order.')" />
                    @else
                        <x-table :headers="[__('Order'), __('Customer'), ['label' => __('Items'), 'align' => 'right'], ['label' => __('Total'), 'align' => 'right'], __('Status'), __('Date')]">
                            @foreach ($metrics['recentOrders'] as $order)
                                <tr class="h-[52px] hover:bg-surface">
                                    <td class="py-3 px-2 font-medium text-ink">
                                        <a href="{{ route('orders.show', $order) }}" class="underline underline-offset-[3px]">
                                            {{ $order->order_number }}
                                        </a>
                                    </td>
                                    <td class="py-3 px-2 text-ink">{{ $order->customer?->name }}</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-muted">{{ (int) ($order->items_sum_quantity ?? 0) }}</td>
                                    <td class="py-3 px-2 text-right font-medium"><x-money :amount="$order->total_amount" /></td>
                                    <td class="py-3 px-2"><x-badge :status="$order->status" /></td>
                                    <td class="py-3 px-2 text-muted text-xs whitespace-nowrap">{{ $order->created_at->format('d M') }}</td>
                                </tr>
                            @endforeach
                        </x-table>
                    @endif
                </section>

                <div data-tour="store-alerts" class="xl:col-span-5 space-y-6">
                    <!-- Low stock alerts -->
                    <section data-tour="staff-pack" class="border border-line rounded-md p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-semibold text-ink">{{ __('Low stock alerts') }}</h2>
                            <a href="{{ route('products.index') }}" class="btn-tertiary min-h-0">{{ __('All products') }}</a>
                        </div>

                        @if ($metrics['lowStockProducts']->isEmpty())
                            <p class="text-sm text-muted">{{ __('All active products are above their stock thresholds.') }}</p>
                        @else
                            <ul class="divide-y divide-line border-t border-b border-line">
                                @foreach ($metrics['lowStockProducts'] as $product)
                                    <li class="py-3 flex items-center justify-between gap-3 text-sm">
                                        <div class="min-w-0">
                                            <p class="font-medium text-ink truncate">{{ $product->name }}</p>
                                            <p class="text-xs text-muted">{{ $product->sku }}</p>
                                        </div>
                                        <div class="flex items-center gap-3 shrink-0">
                                            <span class="text-xs font-semibold text-ink tabular-nums">
                                                {{ __(':qty left', ['qty' => $product->stock_qty]) }}
                                            </span>
                                            <a href="{{ route('products.edit', $product) }}" class="btn-tertiary min-h-0 text-xs">{{ __('Edit') }}</a>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>

                    <!-- Pending COD aging -->
                    <section data-tour="staff-pack" class="border border-line rounded-md p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-semibold text-ink">{{ __('Pending COD queue') }}</h2>
                            <a href="{{ route('cod.index') }}" class="btn-tertiary min-h-0">{{ __('Open COD') }}</a>
                        </div>

                        @if ($metrics['pendingSettlements']->isEmpty())
                            <p class="text-sm text-muted">{{ __('No pending courier settlements.') }}</p>
                        @else
                            <ul class="divide-y divide-line border-t border-b border-line">
                                @foreach ($metrics['pendingSettlements'] as $settlement)
                                    @php
                                        $sOrder = $settlement->shipment?->order;
                                    @endphp
                                    <li class="py-3 flex items-center justify-between gap-3 text-sm">
                                        <div class="min-w-0">
                                            <p class="font-medium text-ink">
                                                {{ $sOrder?->order_number ?? '—' }}
                                                @if ($settlement->isAged())
                                                    <span class="ml-1.5 text-xs font-semibold text-ink">
                                                        ({{ __('Aged :days d', ['days' => $settlement->pendingDays()]) }})
                                                    </span>
                                                @endif
                                            </p>
                                            <p class="text-xs text-muted truncate">{{ $sOrder?->customer?->name }}</p>
                                        </div>
                                        <span class="font-medium text-ink shrink-0">
                                            <x-money :amount="$settlement->netExpected()" />
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                </div>
            </div>
        @elseif (isset($staffQueue))
            <div data-tour="staff-queue" class="grid grid-cols-1 sm:grid-cols-2 border border-line rounded-md overflow-hidden divide-y sm:divide-y-0 sm:divide-x divide-line">
                <div class="p-5">
                    <x-stat :label="__('Pending orders to confirm')" :value="$staffQueue['pendingCount']" />
                </div>
                <div class="p-5">
                    <x-stat :label="__('Confirmed orders waiting to pack')" :value="$staffQueue['confirmedUnpackedCount']" />
                </div>
            </div>

            <section data-tour="staff-pack" class="border border-line rounded-md p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-ink">{{ __('Ready to pack') }}</h2>
                    <a href="{{ route('orders.index', ['status' => 'confirmed']) }}" class="btn-tertiary min-h-0">{{ __('All confirmed orders') }}</a>
                </div>

                @if ($staffQueue['unpackedOrders']->isEmpty())
                    <x-empty-state :message="__('All confirmed orders are packed.')" />
                @else
                    <x-table :headers="[__('Order'), __('Customer'), ['label' => __('Items'), 'align' => 'right'], __('Action')]">
                        @foreach ($staffQueue['unpackedOrders'] as $order)
                            <tr class="h-[52px] hover:bg-surface">
                                <td class="py-3 px-2 font-medium text-ink">
                                    <a href="{{ route('orders.show', $order) }}" class="underline underline-offset-[3px]">
                                        {{ $order->order_number }}
                                    </a>
                                </td>
                                <td class="py-3 px-2">{{ $order->customer?->name }}</td>
                                <td class="py-3 px-2 text-right tabular-nums">{{ (int) ($order->items_sum_quantity ?? 0) }}</td>
                                <td class="py-3 px-2 flex items-center gap-3">
                                    <a href="{{ route('orders.packing-slip', $order) }}" class="btn-tertiary min-h-0">{{ __('Packing slip') }}</a>
                                    <a href="{{ route('orders.show', $order) }}" class="btn-tertiary min-h-0">{{ __('Open') }}</a>
                                </td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </section>
        @endif
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_store_' . ($tourUser->id ?? 0)"
        :steps="$storeTourSteps"
        :auto-start="true"
    />
</x-app-layout>
