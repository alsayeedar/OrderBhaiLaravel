<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Billing\PaymentGateway;
use App\Services\PlanLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(
        private readonly PlanLimiter $planLimiter,
        private readonly PaymentGateway $paymentGateway,
    ) {}

    public function index(Request $request): View
    {
        $tenant = $request->user()->tenant;
        $plans = Plan::query()->where('is_active', true)->orderBy('price_bdt')->get();

        return view('billing.index', [
            'tenant' => $tenant,
            'plans' => $plans,
            'currentPlan' => $tenant->currentPlan(),
            'currentSubscription' => $tenant->currentSubscription,
            'ordersUsed' => $this->planLimiter->ordersUsedThisMonth($tenant),
            'orderLimit' => $this->planLimiter->orderLimit($tenant),
            'userCount' => $this->planLimiter->userCount($tenant),
            'userLimit' => $this->planLimiter->userLimit($tenant),
        ]);
    }

    public function checkout(Request $request, Plan $plan): View
    {
        abort_unless($plan->is_active, 404);

        return view('billing.checkout', [
            'tenant' => $request->user()->tenant,
            'plan' => $plan,
            'currentPlan' => $request->user()->tenant->currentPlan(),
        ]);
    }

    public function processCheckout(Request $request, Plan $plan): RedirectResponse
    {
        abort_unless($plan->is_active, 404);

        $tenant = $request->user()->tenant;
        $isPaid = (float) $plan->price_bdt > 0;

        $paymentReference = $isPaid
            ? $this->paymentGateway->charge($tenant, $plan)
            : 'MOCK-FREE';

        DB::transaction(function () use ($tenant, $plan, $isPaid, $paymentReference) {
            Subscription::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'active')
                ->update(['status' => 'cancelled']);

            Subscription::query()->create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'starts_on' => now('Asia/Dhaka')->toDateString(),
                'ends_on' => $isPaid ? now('Asia/Dhaka')->addMonth()->toDateString() : null,
                'status' => 'active',
                'payment_reference' => $paymentReference,
            ]);
        });

        return redirect()
            ->route('billing.index')
            ->with('toast', __("Switched to {$plan->name} plan."));
    }
}
