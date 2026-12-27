<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\Plan;
use App\Services\Billing\BkashGateway;
use App\Services\Billing\PaymentGateway;
use App\Services\Billing\PaymentManager;
use App\Services\Billing\StripeGateway;
use App\Services\Billing\SubscriptionService;
use App\Services\PlanLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class BillingController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $billing,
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
            'quote' => $this->billing->quote($request->user()->tenant->currentSubscription, $plan),
            'plan' => $plan,
            'currentPlan' => $request->user()->tenant->currentPlan(),
            'gateways' => $gateways,
            'selectedGateway' => old('payment_method', array_key_first($gateways)),
        ]);
    }

    public function cancelScheduled(Request $request): RedirectResponse
    {
        $this->billing->cancel($request->user()->tenant);

        return redirect()->route('billing.index')->with('toast', __('Scheduled change removed.'));
    }

    public function processCheckout(Request $request, Plan $plan): RedirectResponse
    {
        abort_unless($plan->is_active, 404);

        $user = $request->user();
        $tenant = $user->tenant;
        $transaction = $this->billing->begin($tenant, $plan, $user->id,
            $request->string('payment_method')->toString(), $this->paymentManager->availableGateways(),
            $request->input('preview'));

        if (is_string($transaction)) {
            return redirect()->route('billing.index')->with('toast', $transaction);
        }

        $selectedMethod = $transaction->gateway;
        if ($selectedMethod === 'mock') {
            $reference = $this->paymentGateway->charge($tenant, $plan);

            return $this->complete($transaction, $reference, $transaction->quote['due'], 'BDT', []);
        }

        $setting = $this->paymentManager->settingFor($selectedMethod);
        if (! $setting || ! $setting->is_active || ! $setting->isConfigured()) {
            PaymentTransaction::whereKey($transaction->id)->where('status', 'pending')->update(['status' => 'failed']);

            return redirect()
                ->route('billing.checkout', $plan)
                ->withErrors(['payment' => __('Selected payment gateway is not active right now.')]);
        }

        try {
            if ($selectedMethod === 'stripe') {
                $session = $this->stripeGateway->createCheckoutSession($setting, $tenant, $plan, $user, $transaction);
                PaymentTransaction::whereKey($transaction->id)->where('status', 'pending')->update([
                    'gateway_session_id' => $session['session_id'],
                    'raw_response' => $session['raw'],
                ]);

                return redirect()->away($session['redirect_url']);
            }

            if ($selectedMethod === 'bkash') {
                $payment = $this->bkashGateway->createPayment($setting, $tenant, $plan, $transaction);
                PaymentTransaction::whereKey($transaction->id)->where('status', 'pending')->update([
                    'gateway_session_id' => $payment['payment_id'],
                    'raw_response' => $payment['raw'],
                ]);

                return redirect()->away($payment['redirect_url']);
            }
        } catch (Throwable $e) {
            PaymentTransaction::whereKey($transaction->id)->where('status', 'pending')->update([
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
        abort_unless($transaction->gateway === 'stripe' && $transaction->tenant_id === $request->user()->tenant_id, 404);

        if ($transaction->status === 'review') {
            return redirect()->route('billing.index')->withErrors(['payment' => __('Payment needs manual review. Contact support with invoice :id before paying again.', ['id' => $transaction->merchant_invoice])]);
        }

        if ($transaction->status === 'paid') {
            return redirect()
                ->route('billing.index')
                ->with('toast', __('This payment was already processed.'));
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
            PaymentTransaction::whereKey($transaction->id)->where('status', 'pending')->update([
                'status' => 'failed',
                'raw_response' => $result['raw'],
            ]);

            return redirect()
                ->route('billing.checkout', $transaction->plan_id)
                ->withErrors(['payment' => __('Stripe payment was not completed.')]);
        }

        return $this->complete($transaction, $result['payment_intent'] ?? $transaction->gateway_session_id,
            $result['amount_total'], $result['raw']['currency'] ?? '', $result['raw']);
    }

    public function stripeCancel(Request $request, PaymentTransaction $transaction): RedirectResponse
    {
        abort_unless($transaction->gateway === 'stripe' && $transaction->tenant_id === $request->user()->tenant_id, 404);

        if ($transaction->status === 'pending') {
            PaymentTransaction::whereKey($transaction->id)->where('status', 'pending')->update(['status' => 'cancelled']);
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
            ->where('tenant_id', $tenant->id)->where('gateway', 'bkash')
            ->where('gateway_session_id', $paymentId)
            ->first();

        if (! $transaction) {
            return redirect()
                ->route('billing.index')
                ->withErrors(['payment' => __('bKash payment transaction was not found for this shop.')]);
        }

        if ($transaction->status === 'review') {
            return redirect()->route('billing.index')->withErrors(['payment' => __('Payment needs manual review. Contact support with invoice :id before paying again.', ['id' => $transaction->merchant_invoice])]);
        }

        if ($transaction->status === 'paid') {
            return redirect()
                ->route('billing.index')
                ->with('toast', __('This payment was already processed.'));
        }

        $status = strtolower((string) $request->query('status', ''));

        if ($status !== 'success') {
            if ($transaction->status === 'pending') {
                PaymentTransaction::whereKey($transaction->id)->where('status', 'pending')->update([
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
            PaymentTransaction::whereKey($transaction->id)->where('status', 'pending')->update([
                'status' => 'failed',
                'raw_response' => $result['raw'],
            ]);

            return redirect()
                ->route('billing.checkout', $transaction->plan_id)
                ->withErrors(['payment' => $result['message']]);
        }

        return $this->complete($transaction, $result['trx_id'] ?? $transaction->gateway_session_id,
            (int) round((float) ($result['raw']['amount'] ?? 0) * 100), $result['raw']['currency'] ?? '', $result['raw']);
    }

    private function complete(PaymentTransaction $transaction, string $reference, int $amount, string $currency, array $raw): RedirectResponse
    {
        if (! $this->billing->settle($transaction, $reference, $amount, $currency, $raw)) {
            return redirect()->route('billing.index')->withErrors(['payment' => __('Payment needs manual review. Contact support with invoice :id before paying again.', ['id' => $transaction->merchant_invoice])]);
        }

        return redirect()->route('billing.index')->with('toast', __('Payment verified. Subscription updated.'));
    }
}
