<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SettlementStatus;
use App\Http\Controllers\Controller;
use App\Models\CodSettlement;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $now = now('Asia/Dhaka');

        $totalTenants = Tenant::query()->count();
        $activeTenants = Tenant::query()->where('status', 'active')->count();
        $suspendedTenants = Tenant::query()->where('status', 'suspended')->count();

        $ordersToday = Order::withoutGlobalScopes()
            ->whereBetween('created_at', [$now->copy()->startOfDay(), $now->copy()->endOfDay()])
            ->count();

        $ordersThisMonth = Order::withoutGlobalScopes()
            ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->count();

        $platformGmvThisMonth = (float) Order::withoutGlobalScopes()
            ->whereNotNull('delivered_at')
            ->whereBetween('delivered_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->sum('total_amount');

        $platformPendingCod = (float) CodSettlement::withoutGlobalScopes()
            ->where('status', SettlementStatus::Pending->value)
            ->get(['expected_amount', 'courier_fee'])
            ->sum(fn ($s) => (float) $s->expected_amount - (float) $s->courier_fee);

        $planBreakdown = Plan::query()
            ->orderBy('price_bdt')
            ->withCount([
                'subscriptions as active_count' => fn ($query) => $query
                    ->withoutGlobalScopes()
                    ->where('status', 'active'),
            ])
            ->get();

        $totalActiveSubscriptions = (int) $planBreakdown->sum('active_count');

        $estimatedMonthlyRevenue = (float) Subscription::withoutGlobalScopes()
            ->join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->where('subscriptions.status', 'active')
            ->sum('plans.price_bdt');

        $paidTenantsCount = Subscription::withoutGlobalScopes()
            ->join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->where('subscriptions.status', 'active')
            ->where('plans.price_bdt', '>', 0)
            ->count();

        $recentTenants = Tenant::query()
            ->with('currentSubscription.plan')
            ->withCount([
                'users',
                'orders' => fn ($query) => $query->withoutGlobalScopes(),
            ])
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'totalTenants' => $totalTenants,
            'activeTenants' => $activeTenants,
            'suspendedTenants' => $suspendedTenants,
            'ordersToday' => $ordersToday,
            'ordersThisMonth' => $ordersThisMonth,
            'platformGmvThisMonth' => $platformGmvThisMonth,
            'platformPendingCod' => $platformPendingCod,
            'planBreakdown' => $planBreakdown,
            'totalActiveSubscriptions' => $totalActiveSubscriptions,
            'estimatedMonthlyRevenue' => $estimatedMonthlyRevenue,
            'paidTenantsCount' => $paidTenantsCount,
            'recentTenants' => $recentTenants,
        ]);
    }
}
