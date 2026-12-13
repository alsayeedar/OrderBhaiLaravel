<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\Plan;
use App\Services\Billing\BkashGateway;
use App\Services\Billing\PaymentGateway;
use App\Services\Billing\PaymentManager;
use App\Services\Billing\StripeGateway;
use App\Services\PlanLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class BillingController extends Controller
{
    public function __construct(
        private readonly PlanLimiter $planLimiter,
        private readonly PaymentGateway $paymentGateway,
        private readonly PaymentManager $paymentManager,
        private readonly StripeGateway $stripeGateway,
        private readonly BkashGateway $bkashGateway,
    ) {}

    public function index(Request $request): View
    {
        $tenant = $request->user()->tenant;
        $plans = Plan::query()->where('is_active', true)->orderBy('price_bdt')->get();
        $transactions = PaymentTransaction::query()
            ->with('plan')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('billing.index', [
            'tenant' => $tenant,
            'plans' => $plans,
            'currentPlan' => $tenant->currentPlan(),
            'currentSubscription' => $tenant->currentSubscription,
            'ordersUsed' => $this->planLimiter->ordersUsedThisMonth($tenant),
            'orderLimit' => $this->planLimiter->orderLimit($tenant),
            'userCount' => $this->planLimiter->userCount($tenant),
            'userLimit' => $this->planLimiter->userLimit($tenant),
            'transactions' => $transactions,
        ]);
    }

    public function checkout(Request $request, Plan $plan): View
    {
        abort_unless($plan->is_active, 404);

        $gateways = $this->paymentManager->availableGateways();

        return view('billing.checkout', [
            'tenant' => $request->user()->tenant,
            'plan' => $plan,
            'currentPlan' => $request->user()->tenant->currentPlan(),
            'gateways' => $gateways,
            'selectedGateway' => old('payment_method', array_key_first($gateways)),
        ]);
    }

    public function processCheckout(Request $request, Plan $plan): RedirectResponse
    {
        abort_unless($plan->is_active, 404);

        $user = $request->user();
        $tenant = $user->tenant;
        $isPaid = (float) $plan->price_bdt > 0;

        if (! $isPaid) {
            $this->paymentManager->activateSubscription($tenant, $plan, 'MOCK-FREE');

            return redirect()
                ->route('billing.index')
                ->with('toast', __("Switched to {$plan->name} plan."));
        }

        $gateways = $this->paymentManager->availableGateways();
        if ($gateways === []) {
            return redirect()
                ->route('billing.checkout', $plan)
                ->withErrors(['payment' => __('No payment gateway is configured. Please ask the platform admin to configure bKash or Stripe.')]);
        }

        $method = $request->input('payment_method');
        if ($method === null && isset($gateways['mock'])) {
            $method = 'mock';
        }

        $validated = validator(['payment_method' => $method], [
            'payment_method' => ['required', 'string', Rule::in(array_keys($gateways))],
        ])->validate();

        $selectedMethod = $validated['payment_method'];

        $transaction = PaymentTransaction::query()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'user_id' => $user->id,
            'gateway' => $selectedMethod,
            'merchant_invoice' => 'OB-SUB-'.strtoupper(Str::random(10)),
            'amount_bdt' => $plan->price_bdt,
            'status' => 'pending',
        ]);

        if ($selectedMethod === 'mock') {
            $reference = $this->paymentGateway->charge($tenant, $plan);

            $transaction->update([
                'status' => 'paid',
                'transaction_id' => $reference,
                'paid_at' => now(),
            ]);

            $this->paymentManager->activateSubscription($tenant, $plan, $reference);

            return redirect()
                ->route('billing.index')
                ->with('toast', __("Switched to {$plan->name} plan."));
        }

        $setting = $this->paymentManager->settingFor($selectedMethod);
        if (! $setting || ! $setting->is_active || ! $setting->isConfigured()) {
            $transaction->update(['status' => 'failed']);

            return redirect()
                ->route('billing.checkout', $plan)
                ->withErrors(['payment' => __('Selected payment gateway is not active right now.')]);
        }

        try {
            if ($selectedMethod === 'stripe') {
                $session = $this->stripeGateway->createCheckoutSession($setting, $tenant, $plan, $user, $transaction);
                $transaction->update([
                    'gateway_session_id' => $session['session_id'],
                    'raw_response' => $session['raw'],
                ]);

                return redirect()->away($session['redirect_url']);
            }

            if ($selectedMethod === 'bkash') {
                $payment = $this->bkashGateway->createPayment($setting, $tenant, $plan, $transaction);
                $transaction->update([
                    'gateway_session_id' => $payment['payment_id'],
                    'raw_response' => $payment['raw'],
                ]);

                return redirect()->away($payment['redirect_url']);
            }
        } catch (Throwable $e) {
            $transaction->update([
                'status' => 'failed',
                'raw_response' => ['error' => $e->getMessage()],
            ]);

            return redirect()
                ->route('billing.checkout', $plan)
                ->withInput()
                ->withErrors(['payment' => $e->getMessage()]);
        }

        return redirect()
            ->route('billing.checkout', $plan)
            ->withErrors(['payment' => __('Unsupported payment gateway selected.')]);
    }

    public function stripeCallback(Request $request, PaymentTransaction $transaction): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        abort_unless($transaction->gateway === 'stripe', 404);

        if ($transaction->status === 'paid') {
            return redirect()
                ->route('billing.index')
                ->with('toast', __('Your subscription is already active.'));
        }

        $sessionId = (string) $request->query('session_id', '');
        if ($sessionId === '' || $transaction->gateway_session_id !== $sessionId) {
            return redirect()
                ->route('billing.checkout', $transaction->plan_id)
                ->withErrors(['payment' => __('Invalid Stripe checkout session reference.')]);
        }

        $setting = $this->paymentManager->settingFor('stripe');
        if (! $setting || ! $setting->isConfigured()) {
            return redirect()
                ->route('billing.checkout', $transaction->plan_id)
                ->withErrors(['payment' => __('Stripe credentials are no longer configured.')]);
        }

        try {
            $result = $this->stripeGateway->verifySession($setting, $sessionId);
        } catch (Throwable $e) {
            return redirect()
                ->route('billing.checkout', $transaction->plan_id)
                ->withErrors(['payment' => __('Stripe verification failed: :msg', ['msg' => $e->getMessage()])]);
        }

        if (! $result['paid']) {
            $transaction->update([
                'status' => 'failed',
                'raw_response' => $result['raw'],
            ]);

            return redirect()
                ->route('billing.checkout', $transaction->plan_id)
                ->withErrors(['payment' => __('Stripe payment was not completed.')]);
        }

        $plan = $transaction->plan;

        DB::transaction(function () use ($tenant, $plan, $transaction, $result) {
            $locked = PaymentTransaction::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'paid') {
                return;
            }

            $trxRef = 'STRIPE-'.($result['payment_intent'] ?? $locked->merchant_invoice);

            $locked->update([
                'status' => 'paid',
                'transaction_id' => $result['payment_intent'] ?? $locked->gateway_session_id,
                'raw_response' => $result['raw'],
                'paid_at' => now(),
            ]);

            $this->paymentManager->activateSubscription($tenant, $plan, $trxRef);
        });

        return redirect()
            ->route('billing.index')
            ->with('toast', __("Payment verified via Stripe. Switched to {$plan->name} plan."));
    }

    public function stripeCancel(Request $request, PaymentTransaction $transaction): RedirectResponse
    {
        abort_unless($transaction->gateway === 'stripe', 404);

        if ($transaction->status === 'pending') {
            $transaction->update(['status' => 'cancelled']);
        }

        return redirect()
            ->route('billing.checkout', $transaction->plan_id)
            ->withErrors(['payment' => __('Stripe payment was cancelled.')]);
    }

    public function bkashCallback(Request $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        $paymentId = (string) $request->query('paymentID', '');

        if ($paymentId === '') {
            return redirect()
                ->route('billing.index')
                ->withErrors(['payment' => __('Invalid bKash payment reference.')]);
        }

        $transaction = PaymentTransaction::query()
            ->where('gateway', 'bkash')
            ->where('gateway_session_id', $paymentId)
            ->first();

        if (! $transaction) {
            return redirect()
                ->route('billing.index')
                ->withErrors(['payment' => __('bKash payment transaction was not found for this shop.')]);
        }

        if ($transaction->status === 'paid') {
            return redirect()
                ->route('billing.index')
                ->with('toast', __('Your subscription is already active.'));
        }

        $status = strtolower((string) $request->query('status', ''));

        if ($status !== 'success') {
            if ($transaction->status === 'pending') {
                $transaction->update([
                    'status' => $status === 'cancel' ? 'cancelled' : 'failed',
                    'raw_response' => $request->query(),
                ]);
            }

            $msg = $status === 'cancel'
                ? __('bKash payment was cancelled.')
                : __('bKash payment failed. Please try again.');

            return redirect()
                ->route('billing.checkout', $transaction->plan_id)
                ->withErrors(['payment' => $msg]);
        }

        $setting = $this->paymentManager->settingFor('bkash');
        if (! $setting || ! $setting->isConfigured()) {
            return redirect()
                ->route('billing.checkout', $transaction->plan_id)
                ->withErrors(['payment' => __('bKash credentials are no longer configured.')]);
        }

        try {
            $result = $this->bkashGateway->executePayment($setting, $paymentId);
        } catch (Throwable $e) {
            return redirect()
                ->route('billing.checkout', $transaction->plan_id)
                ->withErrors(['payment' => __('bKash execution failed: :msg', ['msg' => $e->getMessage()])]);
        }

        if (! $result['paid']) {
            $transaction->update([
                'status' => 'failed',
                'raw_response' => $result['raw'],
            ]);

            return redirect()
                ->route('billing.checkout', $transaction->plan_id)
                ->withErrors(['payment' => $result['message']]);
        }

        $plan = $transaction->plan;

        DB::transaction(function () use ($tenant, $plan, $transaction, $result) {
            $locked = PaymentTransaction::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'paid') {
                return;
            }

            $trxRef = 'BKASH-'.($result['trx_id'] ?? $locked->merchant_invoice);

            $locked->update([
                'status' => 'paid',
                'transaction_id' => $result['trx_id'] ?? $locked->gateway_session_id,
                'raw_response' => $result['raw'],
                'paid_at' => now(),
            ]);

            $this->paymentManager->activateSubscription($tenant, $plan, $trxRef);
        });

        return redirect()
            ->route('billing.index')
            ->with('toast', __("Payment verified via bKash. Switched to {$plan->name} plan."));
    }
}
