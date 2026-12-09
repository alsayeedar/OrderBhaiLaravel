<x-app-layout :title="__('Dashboard')">
    <x-page-header :title="__('Dashboard')" :subtitle="$tenant?->shop_name">
        @can('create', \App\Models\Order::class)
            <x-slot:actions>
                <x-button :href="route('orders.create')" :full-mobile="true">{{ __('New order') }}</x-button>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <div class="mt-6 space-y-8">
        @if (auth()->user()->hasRole('owner', 'manager') && isset($metrics))
            <!-- Four headline metrics -->
            <div class="grid grid-cols-2 lg:grid-cols-4 border-b border-line divide-y lg:divide-y-0 lg:divide-x divide-line">
                <div class="pr-4 py-2">
                    <x-stat :label="__('Orders today')" :value="$metrics['ordersToday']" />
                </div>
                <div class="pl-4 lg:px-4 py-2">
                    <x-stat :label="__('Sales this month')">
                        <x-slot:value><x-money :amount="$metrics['salesThisMonth']" /></x-slot:value>
                    </x-stat>
                </div>
                <div class="pr-4 lg:px-4 py-2">
                    <x-stat :label="__('Pending COD')">
                        <x-slot:value><x-money :amount="$metrics['pendingCod']" /></x-slot:value>
                    </x-stat>
                </div>
                <div class="pl-4 lg:pl-4 py-2">
                    <x-stat :label="__('Low stock')" :value="$metrics['lowStockCount']" />
                </div>
            </div>

            <!-- 30-day delivery & return rates -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-6 border-b border-line">
                <div>
                    <p class="text-sm font-medium text-muted">{{ __('Delivery success rate (30 days)') }}</p>
                    <p class="mt-1 text-xl font-semibold text-ink tabular-nums">
                        {{ $metrics['deliverySuccessRate'] !== null ? $metrics['deliverySuccessRate'].'%' : __('No data') }}
                    </p>
                </div>
                <div>
                    <p class="text-sm font-medium text-muted">{{ __('Return rate (30 days)') }}</p>
                    <p class="mt-1 text-xl font-semibold text-ink tabular-nums">
                        {{ $metrics['returnRate'] !== null ? $metrics['returnRate'].'%' : __('No data') }}
                    </p>
                </div>
            </div>

            <!-- 14-day chart (Pro reports feature) -->
            <section class="pb-6 border-b border-line space-y-4">
                <h2 class="text-xl font-semibold text-ink">{{ __('Orders in the last 14 days') }}</h2>

                @if ($canViewReports)
                    <div class="h-56 w-full">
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
                    <x-notice :title="__('Reports are included on the Pro plan.')">
                        {{ __('Upgrade to Pro to unlock the 14-day orders chart and top products breakdown.') }}
                        @if (auth()->user()->isOwner())
                            <a href="{{ route('billing.index') }}" class="underline underline-offset-[3px] font-medium ml-1">
                                {{ __('View plans') }}
                            </a>
                        @endif
                    </x-notice>
                @endif
            </section>

            <!-- Recent orders & Top products -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <section class="lg:col-span-7 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-semibold text-ink">{{ __('Recent orders') }}</h2>
                        <a href="{{ route('orders.index') }}" class="btn-tertiary">{{ __('All orders') }}</a>
                    </div>

                    @if ($metrics['recentOrders']->isEmpty())
                        <x-empty-state :message="__('No orders yet. Create your first order.')" />
                    @else
                        <x-table :headers="[__('Order'), __('Customer'), ['label' => __('Total'), 'align' => 'right'], __('Status')]">
                            @foreach ($metrics['recentOrders'] as $order)
                                <tr class="h-[52px] hover:bg-surface">
                                    <td class="py-3 px-2 font-medium text-ink">
                                        <a href="{{ route('orders.show', $order) }}" class="underline underline-offset-[3px]">
                                            {{ $order->order_number }}
                                        </a>
                                    </td>
                                    <td class="py-3 px-2 text-ink">{{ $order->customer?->name }}</td>
                                    <td class="py-3 px-2 text-right"><x-money :amount="$order->total_amount" /></td>
                                    <td class="py-3 px-2"><x-badge :status="$order->status" /></td>
                                </tr>
                            @endforeach
                        </x-table>
                    @endif
                </section>

                <section class="lg:col-span-5 space-y-4">
                    <h2 class="text-xl font-semibold text-ink">{{ __('Top products (30 days)') }}</h2>

                    @if ($canViewReports)
                        @if ($metrics['topProducts']->isEmpty())
                            <x-empty-state :message="__('No delivered orders in the last 30 days.')" />
                        @else
                            <ul class="divide-y divide-line border-t border-b border-line">
                                @foreach ($metrics['topProducts'] as $item)
                                    <li class="py-3 flex items-center justify-between gap-4 text-sm">
                                        <span class="font-medium text-ink">{{ $item->product_name }}</span>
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
        @else
            <x-notice>
                {{ __('Signed in as :role at :shop. Use the sidebar to manage orders and products.', [
                    'role' => auth()->user()->role?->label() ?? 'Member',
                    'shop' => $tenant?->shop_name ?? config('app.name'),
                ]) }}
            </x-notice>
        @endif
    </div>
</x-app-layout>
