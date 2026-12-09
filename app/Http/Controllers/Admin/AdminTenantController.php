<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

    public function index(): View
    {
        $tenants = Tenant::query()
            ->with('currentSubscription.plan')
            ->withCount([
                'users',
                'orders' => fn ($query) => $query->withoutGlobalScopes(),
            ])
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.tenants.index', [
            'tenants' => $tenants,
        ]);
    }

    public function show(Tenant $tenant): View
    {
        $tenant->load('currentSubscription.plan');
        $plans = Plan::query()->where('is_active', true)->orderBy('price_bdt')->get();

        return view('admin.tenants.show', [
            'tenant' => $tenant,
            'plans' => $plans,
            'currentPlan' => $tenant->currentPlan(),
            'ordersUsed' => $this->planLimiter->ordersUsedThisMonth($tenant),
            'orderLimit' => $this->planLimiter->orderLimit($tenant),
            'userCount' => $this->planLimiter->userCount($tenant),
            'userLimit' => $this->planLimiter->userLimit($tenant),
            'totalOrders' => $tenant->orders()->withoutGlobalScopes()->count(),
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
            ->with('toast', __("{$tenant->shop_name} moved to {$plan->name} plan."));
    }

    public function suspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'suspended']);

        return redirect()
            ->route('admin.tenants.show', $tenant)
            ->with('toast', __("{$tenant->shop_name} suspended."));
    }

    public function reactivate(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'active']);

        return redirect()
            ->route('admin.tenants.show', $tenant)
            ->with('toast', __("{$tenant->shop_name} reactivated."));
    }
}
