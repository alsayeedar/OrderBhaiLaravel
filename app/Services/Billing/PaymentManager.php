<?php

namespace App\Services\Billing;

use App\Models\PaymentSetting;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class PaymentManager
{
    public function settingFor(string $gateway): ?PaymentSetting
    {
        return PaymentSetting::query()->where('gateway', $gateway)->first();
    }

    /**
     * @return array<string, array{key: string, label: string, description: string, is_sandbox: bool}>
     */
    public function availableGateways(): array
    {
        $settings = PaymentSetting::query()->get()->keyBy('gateway');
        $gateways = [];

        $bkash = $settings->get('bkash');
        if ($bkash && $bkash->is_active && $bkash->isConfigured()) {
            $gateways['bkash'] = [
                'key' => 'bkash',
                'label' => 'bKash',
                'description' => $bkash->is_sandbox
                    ? 'Pay with bKash Tokenized Checkout (Sandbox).'
                    : 'Pay securely with your bKash wallet.',
                'is_sandbox' => $bkash->is_sandbox,
            ];
        }

        $stripe = $settings->get('stripe');
        if ($stripe && $stripe->is_active && $stripe->isConfigured()) {
            $gateways['stripe'] = [
                'key' => 'stripe',
                'label' => 'Stripe',
                'description' => 'Pay by Visa, Mastercard, or Apple Pay via Stripe.',
                'is_sandbox' => $stripe->is_sandbox,
            ];
        }

        $mock = $settings->get('mock');
        $mockAllowed = $mock === null ? $gateways === [] : $mock->is_active;
        if ($mockAllowed) {
            $gateways['mock'] = [
                'key' => 'mock',
                'label' => 'Sandbox (Mock)',
                'description' => 'Instant simulated payment for testing and demos.',
                'is_sandbox' => true,
            ];
        }

        return $gateways;
    }

    public function activateSubscription(Tenant $tenant, Plan $plan, string $paymentReference): Subscription
    {
        $isPaid = (float) $plan->price_bdt > 0;

        return DB::transaction(function () use ($tenant, $plan, $isPaid, $paymentReference) {
            Subscription::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('status', 'active')
                ->update(['status' => 'cancelled']);

            return Subscription::query()->create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'starts_on' => now('Asia/Dhaka')->toDateString(),
                'ends_on' => $isPaid ? now('Asia/Dhaka')->addMonth()->toDateString() : null,
                'status' => 'active',
                'payment_reference' => $paymentReference,
            ]);
        });
    }
}
