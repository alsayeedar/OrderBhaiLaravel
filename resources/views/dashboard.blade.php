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
            @if (auth()->user()->hasRole('owner', 'manager'))
                <x-button variant="secondary" :href="route('cod.index')" data-tour="store-cod">{{ __('COD reconciliation') }}</x-button>
            @endif
            @can('create', \App\Models\Order::class)
                <x-button :href="route('orders.create')" :full-mobile="true" data-tour="store-new-order">+ {{ __('New order') }}</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-6">
        @if (auth()->user()->hasRole('owner', 'manager') && isset($metrics))
            <!-- 4 Headline KPI cards -->
            <section data-tour="store-kpis" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('Key numbers') }}">
                <div class="app-card">
                    <x-stat
                        :label="__('Orders today')"
                        :value="$metrics['ordersToday']"
                        :helper="__(':total total orders', ['total' => $metrics['totalOrders']])"
                    />
                </div>
                <div class="app-card">
                    <x-stat
                        :label="__('Sales this month')"
                        :helper="__('Delivered orders in :month', ['month' => now('Asia/Dhaka')->format('M')])"
                    >
                        <x-slot:value><x-money :amount="$metrics['salesThisMonth']" /></x-slot:value>
                    </x-stat>
                </div>
                <div class="app-card-dark">
                    <x-stat
                        :dark="true"
                        :label="__('Outstanding COD')"
                        :helper="$metrics['agedCodCount'] > 0 ? __(':count aged > 7 days', ['count' => $metrics['agedCodCount']]) : __('Pending and short payments')"
                    >
                        <x-slot:value><x-money :amount="$metrics['outstandingCod']" /></x-slot:value>
                    </x-stat>
                </div>
                <div class="app-card flex flex-col justify-between">
                    <x-stat
                        :label="__('Low stock')"
                        :value="$metrics['lowStockCount']"
                        :helper="__('Active products at or below threshold')"
                    />
                    <a href="{{ route('products.index') }}" class="mt-2 inline-block font-mono text-xs font-medium underline underline-offset-4">
                        {{ __('See products') }}
                    </a>
                </div>
            </section>

            <!-- Order pipeline strip -->
            <section data-tour="store-pipeline" class="app-card space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Order pipeline') }}</span></h2>
                    <a href="{{ route('orders.index') }}" class="font-mono text-xs underline underline-offset-4">{{ __('View all') }}</a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    @foreach (\App\Enums\OrderStatus::cases() as $statusCase)
                        @php
                            $count = $metrics['statusCounts'][$statusCase->value] ?? 0;
                        @endphp
                        <a
                            href="{{ route('orders.index', ['status' => $statusCase->value]) }}"
                            class="rounded-[14px] border-[1.5px] border-wizard/20 bg-white p-3.5 hover:border-wizard hover:bg-mist/50 transition block"
                        >
                            <p class="font-mono text-xs text-wizard/65">{{ __($statusCase->label()) }}</p>
                            <p class="mt-1.5 text-2xl font-medium text-wizard tabular-nums">{{ $count }}</p>
                        </a>
                    @endforeach
                </div>
            </section>

            <!-- 14-day chart + Delivery performance -->
            <section class="grid gap-5 xl:grid-cols-3">
                <div class="app-card xl:col-span-2 space-y-4">
                    @php
                        $chartCounts = $metrics['ordersPerDay']['counts'] ?? [];
                        $chartTotal = array_sum($chartCounts);
                    @endphp
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Orders in the last 14 days') }}</span></h2>
                            <p class="app-lbl mt-1.5">{{ __('Orders created per day') }}</p>
                        </div>
                        @if ($canViewReports)
                            <span class="rounded-full bg-mist px-3 py-1 font-mono text-xs font-bold text-wizard tabular-nums">
                                {{ __('Total :count', ['count' => $chartTotal]) }}
                            </span>
                        @elseif (auth()->user()->isOwner())
                            <a href="{{ route('billing.index') }}" class="font-mono text-xs underline underline-offset-4">{{ __('Upgrade to Pro') }}</a>
                        @endif
                    </div>

                    @if ($canViewReports)
                        <div class="h-56 w-full">
                            <canvas id="orders-14d-chart" aria-label="{{ __('Orders per day chart') }}" role="img"></canvas>
                        </div>
                        <script>
                            document.addEventListener('DOMContentLoaded', function () {
                                const canvas = document.getElementById('orders-14d-chart');
                                if (!canvas || typeof window.Chart === 'undefined') return;

                                const counts = @json($chartCounts);
                                const bgColors = counts.map((_, idx) => idx === counts.length - 1 ? '#c4f94f' : (idx < counts.length - 7 ? 'rgba(27, 27, 27, 0.2)' : '#1b1b1b'));
                                const borderColors = counts.map((_, idx) => idx === counts.length - 1 ? '#1b1b1b' : 'transparent');
                                const borderWidths = counts.map((_, idx) => idx === counts.length - 1 ? 1.5 : 0);

                                new window.Chart(canvas.getContext('2d'), {
                                    type: 'bar',
                                    data: {
                                        labels: @json($metrics['ordersPerDay']['labels']),
                                        datasets: [{
                                            data: counts,
                                            backgroundColor: bgColors,
                                            borderColor: borderColors,
                                            borderWidth: borderWidths,
                                            borderRadius: 6,
                                            borderSkipped: false,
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
                                                ticks: { color: '#5c5c5c', font: { size: 11 } },
                                            },
                                            y: {
                                                beginAtZero: true,
                                                ticks: {
                                                    stepSize: 1,
                                                    precision: 0,
                                                    color: '#5c5c5c',
                                                    font: { size: 11 },
                                                },
                                                grid: { color: '#efefef' },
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
                                <a href="{{ route('billing.index') }}" class="underline underline-offset-4 font-medium ml-1">
                                    {{ __('View plans') }}
                                </a>
                            @endif
                        </x-notice>
                    @endif
                </div>

                <div class="app-card space-y-4">
                    <div>
                        <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Delivery performance') }}</span></h2>
                        <p class="app-lbl mt-1.5">{{ __('Last 30 days') }}</p>
                    </div>

                    @if ($metrics['deliverySuccessRate'] !== null)
                        <div class="space-y-5 pt-2">
                            <div>
                                <div class="flex items-end justify-between">
                                    <span class="text-sm font-medium">{{ __('Delivered') }} ({{ $metrics['delivered30'] }})</span>
                                    <span class="text-3xl font-medium tabular-nums">{{ $metrics['deliverySuccessRate'] }}%</span>
                                </div>
                                <div class="mt-2 h-3 rounded-full bg-mist overflow-hidden">
                                    <div class="h-3 rounded-full bg-wizard" style="width: {{ $metrics['deliverySuccessRate'] }}%"></div>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-end justify-between">
                                    <span class="text-sm font-medium">{{ __('Returned') }} ({{ $metrics['returned30'] }})</span>
                                    <span class="text-3xl font-medium tabular-nums">{{ $metrics['returnRate'] }}%</span>
                                </div>
                                <div class="mt-2 h-3 rounded-full bg-mist overflow-hidden">
                                    <div class="h-3 rounded-full bg-lime outline outline-1 outline-wizard" style="width: {{ $metrics['returnRate'] }}%"></div>
                                </div>
                            </div>

                            <p class="border-t border-wizard/15 pt-4 text-sm leading-relaxed text-wizard/75">
                                {{ __('Share of completed parcels delivered vs. returned over the last 30 days.') }}
                            </p>
                        </div>
                    @else
                        <div class="py-6 text-sm text-wizard/70">
                            {{ __('No data yet. Delivery and return rates appear once shipped orders complete.') }}
                        </div>
                    @endif
                </div>
            </section>

            <!-- Recent orders + Attention / Top products -->
            <section class="grid gap-5 xl:grid-cols-3">
                <div class="app-card xl:col-span-2 space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Recent orders') }}</span></h2>
                        <a href="{{ route('orders.index') }}" class="font-mono text-xs underline underline-offset-4">{{ __('View all') }}</a>
                    </div>

                    @if ($metrics['recentOrders']->isEmpty())
                        <x-empty-state :message="__('No orders yet. Create your first order.')" />
                    @else
                        <x-table :headers="[__('Order'), __('Customer'), ['label' => __('Items'), 'align' => 'right'], ['label' => __('Total'), 'align' => 'right'], __('Status'), __('Date')]">
                            @foreach ($metrics['recentOrders'] as $order)
                                <tr class="h-[52px] hover:bg-mist/40">
                                    <td class="py-3 px-2 font-medium text-wizard">
                                        <a href="{{ route('orders.show', $order) }}" class="underline underline-offset-4">
                                            {{ $order->order_number }}
                                        </a>
                                    </td>
                                    <td class="py-3 px-2 text-wizard">{{ $order->customer?->name }}</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-wizard/70">{{ (int) ($order->items_sum_quantity ?? 0) }}</td>
                                    <td class="py-3 px-2 text-right font-medium tabular-nums"><x-money :amount="$order->total_amount" /></td>
                                    <td class="py-3 px-2"><x-badge :status="$order->status" /></td>
                                    <td class="py-3 px-2 text-wizard/65 font-mono text-xs whitespace-nowrap">{{ $order->created_at->format('d M') }}</td>
                                </tr>
                            @endforeach
                        </x-table>
                    @endif
                </div>

                <div data-tour="store-alerts" class="space-y-5">
                    <!-- Needs attention summary -->
                    <div class="app-card-dark space-y-4">
                        <h2 class="text-lg font-medium"><span class="wz-hl-w">{{ __('Needs attention') }}</span></h2>
                        <ul class="space-y-3.5 text-sm">
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-lime font-mono text-xs font-bold text-wizard tabular-nums">{{ $metrics['lowStockCount'] }}</span>
                                <span class="text-white/90">{{ __('Products are running low on stock.') }}</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-lime font-mono text-xs font-bold text-wizard tabular-nums">{{ $metrics['agedCodCount'] }}</span>
                                <span class="text-white/90">{{ __('COD payments have been pending for more than 7 days.') }}</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-lime font-mono text-xs font-bold text-wizard tabular-nums">{{ $metrics['statusCounts']['pending'] ?? 0 }}</span>
                                <span class="text-white/90">{{ __('Pending orders waiting for confirmation.') }}</span>
                            </li>
                        </ul>
                        <div class="flex items-center gap-4 pt-1">
                            <a href="{{ route('orders.index', ['status' => 'pending']) }}" class="font-mono text-xs text-lime underline underline-offset-4">{{ __('Review pending') }}</a>
                            <a href="{{ route('cod.index') }}" class="font-mono text-xs text-white/80 underline underline-offset-4">{{ __('Open COD') }}</a>
                        </div>
                    </div>

                    <!-- Top products -->
                    <div class="app-card space-y-3">
                        <div>
                            <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Top products (30 days)') }}</span></h2>
                            <p class="app-lbl mt-1.5">{{ __('Sold in the last 30 days') }}</p>
                        </div>

                        @if ($canViewReports)
                            @if ($metrics['topProducts']->isEmpty())
                                <x-empty-state :message="__('No delivered orders in the last 30 days.')" />
                            @else
                                <ol class="divide-y divide-wizard/10 text-sm">
                                    @foreach ($metrics['topProducts'] as $index => $item)
                                        <li class="flex justify-between gap-4 py-2.5">
                                            <span class="font-medium text-wizard truncate">
                                                <span class="font-mono text-xs text-wizard/50 mr-2">{{ $index + 1 }}.</span>{{ $item->product_name }}
                                            </span>
                                            <span class="font-medium tabular-nums shrink-0">{{ $item->total_qty }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            @endif
                        @else
                            <x-notice>
                                {{ __('Top products by quantity sold require the Pro plan.') }}
                            </x-notice>
                        @endif
                    </div>

                    <!-- Low stock alerts + Pending COD queue -->
                    <div data-tour="staff-pack" class="app-card space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-semibold text-wizard">{{ __('Low stock alerts') }}</h2>
                            <a href="{{ route('products.index') }}" class="font-mono text-xs underline underline-offset-4">{{ __('All products') }}</a>
                        </div>

                        @if ($metrics['lowStockProducts']->isEmpty())
                            <p class="text-sm text-wizard/70">{{ __('All active products are above their stock thresholds.') }}</p>
                        @else
                            <ul class="divide-y divide-wizard/10 border-t border-b border-wizard/10">
                                @foreach ($metrics['lowStockProducts'] as $product)
                                    <li class="py-2.5 flex items-center justify-between gap-3 text-sm">
                                        <div class="min-w-0">
                                            <p class="font-medium text-wizard truncate">{{ $product->name }}</p>
                                            <p class="font-mono text-xs text-wizard/60">{{ $product->sku }}</p>
                                        </div>
                                        <div class="flex items-center gap-3 shrink-0">
                                            <span class="font-mono text-xs font-bold text-wizard tabular-nums">
                                                {{ __(':qty left', ['qty' => $product->stock_qty]) }}
                                            </span>
                                            <a href="{{ route('products.edit', $product) }}" class="font-mono text-xs underline underline-offset-4">{{ __('Edit') }}</a>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <div class="app-card space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-semibold text-wizard">{{ __('Pending COD queue') }}</h2>
                            <a href="{{ route('cod.index') }}" class="font-mono text-xs underline underline-offset-4">{{ __('Open COD') }}</a>
                        </div>

                        @if ($metrics['pendingSettlements']->isEmpty())
                            <p class="text-sm text-wizard/70">{{ __('No pending courier settlements.') }}</p>
                        @else
                            <ul class="divide-y divide-wizard/10 border-t border-b border-wizard/10">
                                @foreach ($metrics['pendingSettlements'] as $settlement)
                                    @php
                                        $sOrder = $settlement->shipment?->order;
                                    @endphp
                                    <li class="py-2.5 flex items-center justify-between gap-3 text-sm">
                                        <div class="min-w-0">
                                            <p class="font-medium text-wizard">
                                                {{ $sOrder?->order_number ?? '—' }}
                                                @if ($settlement->isAged())
                                                    <span class="ml-1.5 badge badge-danger">
                                                        {{ __('Aged :days d', ['days' => $settlement->pendingDays()]) }}
                                                    </span>
                                                @endif
                                            </p>
                                            <p class="text-xs text-wizard/65 truncate">{{ $sOrder?->customer?->name }}</p>
                                        </div>
                                        <span class="font-medium text-wizard shrink-0 tabular-nums">
                                            <x-money :amount="$settlement->netExpected()" />
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </section>
        @elseif (isset($staffQueue))
            <section data-tour="staff-queue" class="grid gap-5 sm:grid-cols-2">
                <div class="app-card">
                    <x-stat :label="__('Pending orders to confirm')" :value="$staffQueue['pendingCount']" />
                </div>
                <div class="app-card-dark">
                    <x-stat :dark="true" :label="__('Confirmed orders waiting to pack')" :value="$staffQueue['confirmedUnpackedCount']" />
                </div>
            </section>

            <section data-tour="staff-pack" class="app-card space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Ready to pack') }}</span></h2>
                    <a href="{{ route('orders.index', ['status' => 'confirmed']) }}" class="font-mono text-xs underline underline-offset-4">{{ __('All confirmed orders') }}</a>
                </div>

                @if ($staffQueue['unpackedOrders']->isEmpty())
                    <x-empty-state :message="__('All confirmed orders are packed.')" />
                @else
                    <x-table :headers="[__('Order'), __('Customer'), ['label' => __('Items'), 'align' => 'right'], __('Action')]">
                        @foreach ($staffQueue['unpackedOrders'] as $order)
                            <tr class="h-[52px] hover:bg-mist/40">
                                <td class="py-3 px-2 font-medium text-wizard">
                                    <a href="{{ route('orders.show', $order) }}" class="underline underline-offset-4">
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
