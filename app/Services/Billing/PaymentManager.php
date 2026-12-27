<?php

namespace App\Services\Billing;

use App\Models\PaymentSetting;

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
        if (config('orderbhai.mock_payments') && ! app()->isProduction() && $mock?->is_active) {
            $gateways['mock'] = [
                'key' => 'mock',
                'label' => 'Sandbox (Mock)',
                'description' => 'Instant simulated payment for testing and demos.',
                'is_sandbox' => true,
            ];
        }

        return $gateways;
    }
}
