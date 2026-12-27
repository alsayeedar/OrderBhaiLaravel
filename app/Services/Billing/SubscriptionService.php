<?php

namespace App\Services\Billing;

use App\Models\PaymentTransaction;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    private function today(): CarbonImmutable
    {
        return CarbonImmutable::today('Asia/Dhaka');
    }

    private function active(int $tenantId): ?Subscription
    {
        // Serialize all mutations on the tenant, even when it has no active plan.
        Tenant::query()->lockForUpdate()->findOrFail($tenantId);

        return Subscription::withoutGlobalScopes()->where('tenant_id', $tenantId)
            ->where('status', 'active')->latest('id')->lockForUpdate()->first();
    }

    private function terms(?Subscription $sub): array
    {
        if ($sub?->billing_terms !== null) {
            return $sub->billing_terms;
        }

        $terms = ['balance' => 0, 'periods' => []];
        if (! $sub?->ends_on || ! $sub->payment_reference) {
            return $terms;
        }

        // Legacy payments used gateway-prefixed references. Never credit a grant at list price.
        $reference = preg_replace('/^(STRIPE|BKASH)-/', '', $sub->payment_reference);
        $amount = PaymentTransaction::withoutGlobalScopes()->where('tenant_id', $sub->tenant_id)
            ->where('plan_id', $sub->plan_id)->where('status', 'paid')
            ->where('transaction_id', $reference)->value('amount_bdt');
        if ($amount) {
            $terms['periods'][] = [$sub->starts_on->toDateString(), $sub->ends_on->toDateString(), (int) round($amount * 100)];
        }

        return $terms;
    }

    public function quote(?Subscription $sub, Plan $plan): array
    {
        $today = $this->today();
        $end = $sub?->ends_on?->toDateString();
        $price = (int) round($plan->price_bdt * 100);
        $current = (int) round(($sub?->plan?->price_bdt ?? 0) * 100);
        $action = match (true) {
            $plan->id === $sub?->plan_id => $price ? 'renew' : 'current',
            $end && $price < $current => 'schedule',
            default => 'switch',
        };

        $terms = $this->terms($sub);
        $available = $terms['balance'];
        if ($action === 'switch' && $price > 0) {
            foreach ($terms['periods'] as [$from, $through, $value]) {
                $start = CarbonImmutable::parse($from, 'Asia/Dhaka');
                $stop = CarbonImmutable::parse($through, 'Asia/Dhaka')->addDay();
                if ($stop > $today && $stop > $start) {
                    $available += (int) round($value * $start->max($today)->diffInDays($stop) / $start->diffInDays($stop));
                }
            }
        }

        $start = $end && in_array($action, ['renew', 'schedule'], true)
            ? CarbonImmutable::parse($end, 'Asia/Dhaka')->addDay() : $today;
        $credit = $action === 'schedule' ? 0 : min($price, $available);

        return [
            'source' => $sub?->id, 'scheduled' => $sub?->scheduled_plan_id,
            'target' => $plan->id, 'action' => $action, 'price' => $price,
            'start' => $start->toDateString(),
            'end' => $price ? $start->addMonthNoOverflow()->subDay()->toDateString() : null,
            'credit' => $credit, 'balance' => $available - $credit,
            'due' => $action === 'schedule' ? 0 : $price - $credit,
        ];
    }

    public function begin(Tenant $tenant, Plan $plan, int $userId, ?string $gateway, array $gateways, ?string $preview): PaymentTransaction|string
    {
        return DB::transaction(function () use ($tenant, $plan, $userId, $gateway, $gateways, $preview) {
            $sub = $this->active($tenant->id);
            $plan = Plan::query()->where('is_active', true)->lockForUpdate()->findOrFail($plan->id);
            $quote = $this->quote($sub, $plan);
            if ($preview !== null && $preview !== hash('sha256', json_encode($quote))) {
                throw ValidationException::withMessages(['payment' => __('Your plan or price changed. Review the new amount before confirming.')]);
            }

            if ($quote['action'] === 'current') {
                return __('This plan is already active.');
            }
            if ($quote['action'] === 'schedule') {
                $sub->update(['scheduled_plan_id' => $plan->id]);

                return __('Plan change scheduled for :date.', ['date' => $quote['start']]);
            }
            if (! $quote['due']) {
                $this->apply($tenant->id, $sub, $quote, 'NO-CHARGE');

                return __('Plan updated.');
            }
            if (! $gateways) {
                throw ValidationException::withMessages(['payment' => __('No payment gateway is configured.')]);
            }
            if (! isset($gateways[$gateway])) {
                throw ValidationException::withMessages(['payment_method' => __('Select an available payment method.')]);
            }

            return PaymentTransaction::query()->create([
                'tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'user_id' => $userId,
                'gateway' => $gateway, 'merchant_invoice' => 'OB-SUB-'.strtoupper(Str::random(10)),
                'amount_bdt' => $quote['due'] / 100, 'status' => 'pending', 'quote' => $quote,
            ]);
        });
    }

    public function settle(PaymentTransaction $payment, string $reference, int $amount, string $currency, array $raw): bool
    {
        return DB::transaction(function () use ($payment, $reference, $amount, $currency, $raw) {
            $sub = $this->active($payment->tenant_id);
            $tx = PaymentTransaction::query()->lockForUpdate()->findOrFail($payment->id);
            if (in_array($tx->status, ['paid', 'review'], true)) {
                return $tx->status === 'paid';
            }
            $plan = Plan::query()->lockForUpdate()->findOrFail($tx->plan_id);
            $quote = $this->quote($sub, $plan);
            // MySQL may reorder JSON keys. A late payment must never replace a newer decision.
            $valid = $plan->is_active && $tx->quote && $quote == $tx->quote
                && $amount === $quote['due'] && $amount === (int) round($tx->amount_bdt * 100)
                && strtoupper($currency) === 'BDT';
            $tx->update(['status' => $valid ? 'paid' : 'review', 'transaction_id' => $reference,
                'raw_response' => $raw, 'paid_at' => now()]);
            if ($valid) {
                $prefix = $tx->gateway === 'mock' ? '' : strtoupper($tx->gateway).'-';
                $this->apply($tx->tenant_id, $sub, $quote, $prefix.$reference);
            }

            return $valid;
        });
    }

    private function apply(int $tenantId, ?Subscription $sub, array $quote, string $reference): void
    {
        $renew = $quote['action'] === 'renew';
        $periods = $renew ? $this->terms($sub)['periods'] : [];
        $today = $this->today()->toDateString();
        $periods = array_values(array_filter($periods, fn ($period) => $period[1] >= $today));
        if ($quote['price']) {
            $periods[] = [$quote['start'], $quote['end'], $quote['price']];
        }

        $this->replace($tenantId, $quote['target'], $quote['end'], $reference,
            ['balance' => $quote['balance'], 'periods' => $periods]);
    }

    private function replace(int $tenantId, int $planId, ?string $end, string $reference, array $terms, ?int $scheduled = null, string $status = 'cancelled'): void
    {
        Subscription::withoutGlobalScopes()->where('tenant_id', $tenantId)->where('status', 'active')
            ->update(['status' => $status]);
        Subscription::withoutGlobalScopes()->create([
            'tenant_id' => $tenantId, 'plan_id' => $planId,
            'starts_on' => $this->today()->toDateString(), 'ends_on' => $end,
            'status' => 'active', 'payment_reference' => $reference,
            'billing_terms' => $terms, 'scheduled_plan_id' => $scheduled,
        ]);
    }

    public function cancel(Tenant $tenant): void
    {
        DB::transaction(fn () => $this->active($tenant->id)?->update(['scheduled_plan_id' => null]));
    }

    public function grant(Tenant $tenant, Plan $plan, ?int $days): void
    {
        DB::transaction(function () use ($tenant, $plan, $days) {
            $sub = $this->active($tenant->id);
            $today = $this->today();
            $end = $days ? $today->addDays($days) : $today->addMonthNoOverflow();
            $this->replace($tenant->id, $plan->id, $plan->price_bdt > 0 ? $end->subDay()->toDateString() : null,
                'ADMIN-OVERRIDE', ['balance' => $sub?->billing_terms['balance'] ?? 0, 'periods' => []]);
        });
    }

    public function expire(int $tenantId): bool
    {
        return DB::transaction(function () use ($tenantId) {
            $sub = $this->active($tenantId);
            if (! $sub?->ends_on || $sub->ends_on->toDateString() >= $this->today()->toDateString()) {
                return false;
            }
            $free = Plan::where('slug', 'free')->firstOrFail();
            $target = $sub->scheduledPlan;
            $requiresPayment = $target?->is_active && $target->price_bdt > 0;
            $next = $target?->is_active && ! $requiresPayment ? $target : $free;
            $this->replace($tenantId, $next->id, null, 'AUTO-EXPIRED',
                ['balance' => $sub->billing_terms['balance'] ?? 0, 'periods' => []],
                $requiresPayment ? $target->id : null, 'expired');

            return true;
        });
    }
}
