<?php

namespace App\Services\Billing;

use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use RuntimeException;
use Stripe\StripeClient;

class StripeGateway
{
    public function createCheckoutSession(
        PaymentSetting $setting,
        Tenant $tenant,
        Plan $plan,
        User $user,
        PaymentTransaction $transaction,
    ): array {
        if (! $setting->secret_key) {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        $client = new StripeClient($setting->secret_key);
        $amountPaisa = (int) round(((float) $transaction->amount_bdt) * 100);

        $session = $client->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $user->email,
            'client_reference_id' => $transaction->merchant_invoice,
            'line_items' => [[
                'price_data' => [
                    'currency' => 'bdt',
                    'unit_amount' => $amountPaisa,
                    'product_data' => [
                        'name' => "OrderBhai {$plan->name} Plan (1 Month)",
                    ],
                ],
                'quantity' => 1,
            ]],
            'metadata' => [
                'tenant_id' => (string) $tenant->id,
                'plan_id' => (string) $plan->id,
                'merchant_invoice' => $transaction->merchant_invoice,
            ],
            'success_url' => route('billing.stripe.callback', ['transaction' => $transaction->merchant_invoice]).'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('billing.stripe.cancel', ['transaction' => $transaction->merchant_invoice]),
        ]);

        if (empty($session->url) || empty($session->id)) {
            throw new RuntimeException('Stripe did not return a valid checkout URL.');
        }

        return [
            'session_id' => (string) $session->id,
            'redirect_url' => (string) $session->url,
            'raw' => method_exists($session, 'toArray') ? $session->toArray() : [],
        ];
    }

    /**
     * @return array{paid: bool, payment_intent: ?string, amount_total: int, raw: array<string, mixed>}
     */
    public function verifySession(PaymentSetting $setting, string $sessionId): array
    {
        if (! $setting->secret_key) {
            throw new RuntimeException('Stripe secret key is not configured.');
        }

        $client = new StripeClient($setting->secret_key);
        $session = $client->checkout->sessions->retrieve($sessionId);

        $paid = ($session->payment_status ?? null) === 'paid';
        $paymentIntent = is_string($session->payment_intent ?? null)
            ? $session->payment_intent
            : ($session->id ?? null);

        return [
            'paid' => $paid,
            'payment_intent' => $paymentIntent ? (string) $paymentIntent : null,
            'amount_total' => (int) ($session->amount_total ?? 0),
            'raw' => method_exists($session, 'toArray') ? $session->toArray() : [],
        ];
    }
}
