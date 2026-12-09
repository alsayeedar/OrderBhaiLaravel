<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
        $ordersThisMonth = Order::withoutGlobalScopes()
            ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->count();

        $planBreakdown = Plan::query()
            ->orderBy('price_bdt')
            ->withCount([
                'subscriptions as active_count' => fn ($query) => $query
                    ->withoutGlobalScopes()
                    ->where('status', 'active'),
            ])
            ->get();

        $estimatedMonthlyRevenue = (float) Subscription::withoutGlobalScopes()
            ->join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->where('subscriptions.status', 'active')
            ->sum('plans.price_bdt');

        return view('admin.dashboard', [
            'totalTenants' => $totalTenants,
            'activeTenants' => $activeTenants,
            'ordersThisMonth' => $ordersThisMonth,
            'planBreakdown' => $planBreakdown,
            'estimatedMonthlyRevenue' => $estimatedMonthlyRevenue,
        ]);
    }
}
