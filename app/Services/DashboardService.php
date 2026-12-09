<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\SettlementStatus;
use App\Models\CodSettlement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function metrics(Tenant $tenant): array
    {
        $now = now('Asia/Dhaka');
        $todayStart = $now->copy()->startOfDay();
        $todayEnd = $now->copy()->endOfDay();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();
        $thirtyDaysStart = $now->copy()->subDays(30)->startOfDay();
        $fourteenDaysStart = $now->copy()->subDays(13)->startOfDay();

        $ordersToday = Order::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->count();

        $salesThisMonth = (float) Order::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereNotNull('delivered_at')
            ->whereBetween('delivered_at', [$monthStart, $monthEnd])
            ->sum('total_amount');

        $allPendingSettlements = CodSettlement::withoutGlobalScopes()
            ->with('shipment.order.customer')
            ->where('tenant_id', $tenant->id)
            ->where('status', SettlementStatus::Pending->value)
            ->orderBy('created_at')
            ->get();

        $pendingCod = (float) $allPendingSettlements
            ->sum(fn ($s) => (float) $s->expected_amount - (float) $s->courier_fee);

        $agedCodCount = $allPendingSettlements
            ->filter(fn (CodSettlement $s) => $s->isAged())
            ->count();

        $lowStockQuery = Product::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->whereColumn('stock_qty', '<=', 'low_stock_threshold');

        $lowStockCount = (clone $lowStockQuery)->count();
        $lowStockProducts = (clone $lowStockQuery)
            ->orderBy('stock_qty')
            ->limit(5)
            ->get();

        $delivered30 = Order::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereNotNull('delivered_at')
            ->whereBetween('delivered_at', [$thirtyDaysStart, $todayEnd])
            ->count();

        $returned30 = Order::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereNotNull('returned_at')
            ->whereBetween('returned_at', [$thirtyDaysStart, $todayEnd])
            ->count();

        $rateDenominator = $delivered30 + $returned30;
        $deliverySuccessRate = $rateDenominator > 0 ? round(($delivered30 / $rateDenominator) * 100, 1) : null;
        $returnRate = $rateDenominator > 0 ? round(($returned30 / $rateDenominator) * 100, 1) : null;

        $rawStatusCounts = Order::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [];
        foreach (OrderStatus::cases() as $statusCase) {
            $statusCounts[$statusCase->value] = (int) ($rawStatusCounts[$statusCase->value] ?? 0);
        }

        $ordersPerDay = $this->buildOrdersPerDay($tenant, $fourteenDaysStart, $todayEnd);
        $topProducts = $this->topProducts30Days($tenant, $thirtyDaysStart, $todayEnd);
        $recentOrders = Order::withoutGlobalScopes()
            ->with('customer')
            ->withSum('items', 'quantity')
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return [
            'ordersToday' => $ordersToday,
            'salesThisMonth' => $salesThisMonth,
            'pendingCod' => $pendingCod,
            'agedCodCount' => $agedCodCount,
            'lowStockCount' => $lowStockCount,
            'lowStockProducts' => $lowStockProducts,
            'pendingSettlements' => $allPendingSettlements->take(5),
            'deliverySuccessRate' => $deliverySuccessRate,
            'returnRate' => $returnRate,
            'delivered30' => $delivered30,
            'returned30' => $returned30,
            'statusCounts' => $statusCounts,
            'totalOrders' => array_sum($statusCounts),
            'ordersPerDay' => $ordersPerDay,
            'topProducts' => $topProducts,
            'recentOrders' => $recentOrders,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function staffWorkspace(Tenant $tenant): array
    {
        $pendingCount = Order::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', OrderStatus::Pending->value)
            ->count();

        $confirmedUnpacked = Order::withoutGlobalScopes()
            ->with('customer')
            ->withSum('items', 'quantity')
            ->where('tenant_id', $tenant->id)
            ->where('status', OrderStatus::Confirmed->value)
            ->whereNull('packed_at')
            ->orderBy('confirmed_at')
            ->limit(8)
            ->get();

        return [
            'pendingCount' => $pendingCount,
            'confirmedUnpackedCount' => $confirmedUnpacked->count(),
            'unpackedOrders' => $confirmedUnpacked,
        ];
    }

    /**
     * @return array{labels: list<string>, counts: list<int>}
     */
    private function buildOrdersPerDay(Tenant $tenant, $start, $end): array
    {
        $rawOrders = Order::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereBetween('created_at', [$start, $end])
            ->get(['created_at']);

        $countsByDate = [];
        foreach ($rawOrders as $order) {
            $dateKey = $order->created_at->copy()->timezone('Asia/Dhaka')->format('Y-m-d');
            $countsByDate[$dateKey] = ($countsByDate[$dateKey] ?? 0) + 1;
        }

        $labels = [];
        $counts = [];

        for ($i = 0; $i < 14; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->format('Y-m-d');
            $labels[] = $day->format('d M');
            $counts[] = $countsByDate[$key] ?? 0;
        }

        return [
            'labels' => $labels,
            'counts' => $counts,
        ];
    }

    private function topProducts30Days(Tenant $tenant, $start, $end): Collection
    {
        return OrderItem::withoutGlobalScopes()
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('order_items.tenant_id', $tenant->id)
            ->where('orders.tenant_id', $tenant->id)
            ->whereNotNull('orders.delivered_at')
            ->whereBetween('orders.delivered_at', [$start, $end])
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->select(
                'order_items.product_id',
                'order_items.product_name',
                DB::raw('SUM(order_items.quantity) as total_qty')
            )
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();
    }
}
