<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\SettlementStatus;
use App\Http\Controllers\Controller;
use App\Models\CodSettlement;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Services\PlanLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminTenantController extends Controller
{
    public function __construct(private readonly PlanLimiter $planLimiter) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');
        $planSlug = (string) $request->query('plan', 'all');

        if (! in_array($status, ['all', 'active', 'suspended'], true)) {
            $status = 'all';
        }

        $plans = Plan::query()->orderBy('price_bdt')->get();
        $monthStart = now('Asia/Dhaka')->startOfMonth();
        $monthEnd = now('Asia/Dhaka')->endOfMonth();

        $tenants = Tenant::query()
            ->with('currentSubscription.plan')
            ->withCount([
                'users',
                'orders' => fn ($query) => $query->withoutGlobalScopes(),
                'orders as month_orders_count' => fn ($query) => $query
                    ->withoutGlobalScopes()
                    ->whereBetween('created_at', [$monthStart, $monthEnd]),
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('shop_name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('owner_phone', 'like', "%{$search}%");
                });
            })
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($planSlug !== 'all', function ($query) use ($planSlug) {
                $query->whereHas('currentSubscription.plan', fn ($q) => $q->where('slug', $planSlug));
            })
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.tenants.index', [
            'tenants' => $tenants,
            'plans' => $plans,
            'search' => $search,
            'activeStatus' => $status,
            'activePlan' => $planSlug,
        ]);
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load('currentSubscription.plan');
        $plans = Plan::query()->where('is_active', true)->orderBy('price_bdt')->get();

        $deliveredOrders = $tenant->orders()
            ->withoutGlobalScopes()
            ->where('status', OrderStatus::Delivered->value)
            ->count();

        $pendingCod = (float) CodSettlement::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', SettlementStatus::Pending->value)
            ->get(['expected_amount', 'courier_fee'])
            ->sum(fn ($s) => (float) $s->expected_amount - (float) $s->courier_fee);

        return view('admin.tenants.show', [
            'tenant' => $tenant,
            'plans' => $plans,
            'currentPlan' => $tenant->currentPlan(),
            'currentSubscription' => $tenant->currentSubscription,
            'ordersUsed' => $this->planLimiter->ordersUsedThisMonth($tenant),
            'orderLimit' => $this->planLimiter->orderLimit($tenant),
            'productCount' => $this->planLimiter->productCount($tenant),
            'productLimit' => $this->planLimiter->productLimit($tenant),
            'userCount' => $this->planLimiter->userCount($tenant),
            'userLimit' => $this->planLimiter->userLimit($tenant),
            'totalOrders' => $tenant->orders()->withoutGlobalScopes()->count(),
            'deliveredOrders' => $deliveredOrders,
            'pendingCod' => $pendingCod,
        ]);
    }

    public function changePlan(Request $request, Tenant $tenant): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
        ]);

        $plan = Plan::query()->findOrFail($validated['plan_id']);
        $isPaid = (float) $plan->price_bdt > 0;

        DB::transaction(function () use ($tenant, $plan, $isPaid) {
            Subscription::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'active')
                ->update(['status' => 'cancelled']);

            Subscription::withoutGlobalScopes()->create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'starts_on' => now('Asia/Dhaka')->toDateString(),
                'ends_on' => $isPaid ? now('Asia/Dhaka')->addMonth()->toDateString() : null,
                'status' => 'active',
                'payment_reference' => 'ADMIN-OVERRIDE',
            ]);
        });

        return redirect()
            ->route('admin.tenants.show', $tenant)
            ->with('active_tab', 'plan')
            ->with('toast', __("{$tenant->shop_name} moved to {$plan->name} plan."));
    }

    public function suspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'suspended']);

        return redirect()
            ->route('admin.tenants.show', $tenant)
            ->with('active_tab', 'access')
            ->with('toast', __("{$tenant->shop_name} suspended."));
    }

    public function reactivate(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'active']);

        return redirect()
            ->route('admin.tenants.show', $tenant)
            ->with('active_tab', 'access')
            ->with('toast', __("{$tenant->shop_name} reactivated."));
    }
}
