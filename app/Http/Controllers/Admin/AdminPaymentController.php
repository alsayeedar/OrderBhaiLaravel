<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePaymentSettingsRequest;
use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminPaymentController extends Controller
{
    public function index(): View
    {
        $settings = PaymentSetting::query()->get()->keyBy('gateway');

        $bkash = $settings->get('bkash');
        $stripe = $settings->get('stripe');
        $mock = $settings->get('mock');

        $transactions = PaymentTransaction::withoutGlobalScopes()
            ->with(['tenant', 'plan', 'user'])
            ->orderByDesc('id')
            ->paginate(20);

        $totalPaidRevenue = (float) PaymentTransaction::withoutGlobalScopes()
            ->where('status', 'paid')
            ->sum('amount_bdt');

        $paidCount = PaymentTransaction::withoutGlobalScopes()->where('status', 'paid')->count();
        $pendingCount = PaymentTransaction::withoutGlobalScopes()->where('status', 'pending')->count();
        $failedCount = PaymentTransaction::withoutGlobalScopes()->whereIn('status', ['failed', 'cancelled'])->count();

        return view('admin.payments.index', [
            'bkash' => $bkash,
            'stripe' => $stripe,
            'mockActive' => $mock ? $mock->is_active : true,
            'defaultBkashCallbackUrl' => rtrim((string) config('app.url'), '/').route('billing.bkash.callback', [], false),
            'transactions' => $transactions,
            'totalPaidRevenue' => $totalPaidRevenue,
            'paidCount' => $paidCount,
            'pendingCount' => $pendingCount,
            'failedCount' => $failedCount,
        ]);
    }

    public function update(UpdatePaymentSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated) {
            $bkash = PaymentSetting::query()->firstOrNew(['gateway' => 'bkash']);
            $bkash->is_active = $request->boolean('bkash_active');
            $bkash->is_sandbox = $request->boolean('bkash_sandbox', true);
            if (filled($validated['bkash_app_key'] ?? null)) {
                $bkash->public_key = trim((string) $validated['bkash_app_key']);
            }
            if (filled($validated['bkash_app_secret'] ?? null)) {
                $bkash->secret_key = trim((string) $validated['bkash_app_secret']);
            }
            if (filled($validated['bkash_username'] ?? null)) {
                $bkash->username = trim((string) $validated['bkash_username']);
            }
            if (filled($validated['bkash_password'] ?? null)) {
                $bkash->password = trim((string) $validated['bkash_password']);
            }
            $bkash->callback_url = filled($validated['bkash_callback_url'] ?? null)
                ? trim((string) $validated['bkash_callback_url'])
                : null;
            $bkash->save();

            $stripe = PaymentSetting::query()->firstOrNew(['gateway' => 'stripe']);
            $stripe->is_active = $request->boolean('stripe_active');
            $stripe->is_sandbox = $request->boolean('stripe_sandbox', true);
            if (filled($validated['stripe_public_key'] ?? null)) {
                $stripe->public_key = trim((string) $validated['stripe_public_key']);
            }
            if (filled($validated['stripe_secret_key'] ?? null)) {
                $stripe->secret_key = trim((string) $validated['stripe_secret_key']);
            }
            if (filled($validated['stripe_webhook_secret'] ?? null)) {
                $stripe->webhook_secret = trim((string) $validated['stripe_webhook_secret']);
            }
            $stripe->save();

            PaymentSetting::query()->updateOrCreate(
                ['gateway' => 'mock'],
                ['is_active' => $request->boolean('mock_active'), 'is_sandbox' => true],
            );
        });

        return redirect()
            ->route('admin.payments.index')
            ->with('toast', __('Payment gateway settings updated.'));
    }
}
