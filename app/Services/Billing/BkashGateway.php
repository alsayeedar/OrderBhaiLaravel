<?php

namespace App\Services\Billing;

use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BkashGateway
{
    public function baseUrl(PaymentSetting $setting): string
    {
        return $setting->is_sandbox
            ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'
            : 'https://tokenized.pay.bka.sh/v1.2.0-beta';
    }

    public function grantToken(PaymentSetting $setting): string
    {
        if (! $setting->isConfigured()) {
            throw new RuntimeException('bKash credentials are incomplete.');
        }

        $response = Http::timeout(20)
            ->withHeaders([
                'Accept' => 'application/json',
                'username' => (string) $setting->username,
                'password' => (string) $setting->password,
            ])
            ->post($this->baseUrl($setting).'/tokenized/checkout/token/grant', [
                'app_key' => (string) $setting->public_key,
                'app_secret' => (string) $setting->secret_key,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('bKash token request failed with HTTP '.$response->status().'.');
        }

        $token = $response->json('id_token');
        if (! is_string($token) || $token === '') {
            $msg = (string) ($response->json('statusMessage') ?? 'Unknown bKash auth error.');
            throw new RuntimeException("bKash authentication failed: {$msg}");
        }

        return $token;
    }

    /**
     * @return array{payment_id: string, redirect_url: string, raw: array<string, mixed>}
     */
    public function createPayment(
        PaymentSetting $setting,
        Tenant $tenant,
        Plan $plan,
        PaymentTransaction $transaction,
    ): array {
        $token = $this->grantToken($setting);
        $callbackUrl = $this->resolveCallbackUrl($setting);

        $response = Http::timeout(20)
            ->withHeaders([
                'Accept' => 'application/json',
                'Authorization' => $token,
                'X-APP-Key' => (string) $setting->public_key,
            ])
            ->post($this->baseUrl($setting).'/tokenized/checkout/create', [
                'mode' => '0011',
                'payerReference' => (string) $tenant->id,
                'callbackURL' => $callbackUrl,
                'amount' => number_format((float) $transaction->amount_bdt, 2, '.', ''),
                'currency' => 'BDT',
                'intent' => 'sale',
                'merchantInvoiceNumber' => $transaction->merchant_invoice,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('bKash create payment failed with HTTP '.$response->status().'.');
        }

        $data = $response->json() ?? [];
        if (($data['statusCode'] ?? null) !== '0000' || empty($data['bkashURL']) || empty($data['paymentID'])) {
            $msg = (string) ($data['statusMessage'] ?? 'Unable to initialize bKash payment.');
            throw new RuntimeException("bKash payment initialization failed: {$msg} (Callback URL used: {$callbackUrl})");
        }

        return [
            'payment_id' => (string) $data['paymentID'],
            'redirect_url' => (string) $data['bkashURL'],
            'raw' => $data,
        ];
    }

    public function resolveCallbackUrl(PaymentSetting $setting): string
    {
        if (filled($setting->callback_url)) {
            return trim((string) $setting->callback_url);
        }

        $routePath = route('billing.bkash.callback', [], false);
        $currentHost = request()->getHost();
        $isLocalHost = in_array($currentHost, ['localhost', '127.0.0.1', '::1'], true);

        if (request()->isSecure() && ! $isLocalHost) {
            return request()->getSchemeAndHttpHost().$routePath;
        }

        $appUrl = rtrim((string) config('app.url'), '/');
        if ($appUrl !== '' && ! str_contains($appUrl, 'localhost') && ! str_contains($appUrl, '127.0.0.1')) {
            if (str_starts_with($appUrl, 'http://')) {
                $appUrl = 'https://'.substr($appUrl, 7);
            }

            return $appUrl.$routePath;
        }

        return route('billing.bkash.callback');
    }

    /**
     * @return array{paid: bool, trx_id: ?string, message: string, raw: array<string, mixed>}
     */
    public function executePayment(PaymentSetting $setting, string $paymentId): array
    {
        $token = $this->grantToken($setting);

        $response = Http::timeout(25)
            ->withHeaders([
                'Accept' => 'application/json',
                'Authorization' => $token,
                'X-APP-Key' => (string) $setting->public_key,
            ])
            ->post($this->baseUrl($setting).'/tokenized/checkout/execute', [
                'paymentID' => $paymentId,
            ]);

        if (! $response->successful()) {
            return $this->queryPayment($setting, $token, $paymentId);
        }

        $data = $response->json() ?? [];
        $paid = ($data['statusCode'] ?? null) === '0000' && ($data['transactionStatus'] ?? null) === 'Completed';

        if (! $paid && ($data['statusCode'] ?? null) === '2029') {
            return $this->queryPayment($setting, $token, $paymentId);
        }

        return [
            'paid' => $paid,
            'trx_id' => isset($data['trxID']) ? (string) $data['trxID'] : null,
            'message' => (string) ($data['statusMessage'] ?? ($paid ? 'Payment completed.' : 'Payment was not completed.')),
            'raw' => $data,
        ];
    }

    /**
     * @return array{paid: bool, trx_id: ?string, message: string, raw: array<string, mixed>}
     */
    private function queryPayment(PaymentSetting $setting, string $token, string $paymentId): array
    {
        $response = Http::timeout(20)
            ->withHeaders([
                'Accept' => 'application/json',
                'Authorization' => $token,
                'X-APP-Key' => (string) $setting->public_key,
            ])
            ->post($this->baseUrl($setting).'/tokenized/checkout/payment/status', [
                'paymentID' => $paymentId,
            ]);

        $data = $response->json() ?? [];
        $paid = ($data['statusCode'] ?? null) === '0000' && ($data['transactionStatus'] ?? null) === 'Completed';

        return [
            'paid' => $paid,
            'trx_id' => isset($data['trxID']) ? (string) $data['trxID'] : null,
            'message' => (string) ($data['statusMessage'] ?? ($paid ? 'Payment completed.' : 'Payment verification failed.')),
            'raw' => $data,
        ];
    }
}
