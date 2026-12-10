<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;

class PlanLimiter
{
    public function userCount(Tenant $tenant): int
    {
        return $tenant->users()->count();
    }

    public function userLimit(Tenant $tenant): int
    {
        return $tenant->currentPlan()?->user_limit ?? 1;
    }

    public function canAddUser(Tenant $tenant): bool
    {
        $plan = $tenant->currentPlan();

        if (! $plan) {
            return false;
        }

        return $this->userCount($tenant) < $plan->user_limit;
    }

    public function ordersUsedThisMonth(Tenant $tenant): int
    {
        $start = now('Asia/Dhaka')->startOfMonth();
        $end = now('Asia/Dhaka')->endOfMonth();

        return Order::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereBetween('created_at', [$start, $end])
            ->count();
    }

    public function orderLimit(Tenant $tenant): ?int
    {
        return $tenant->currentPlan()?->order_limit;
    }

    public function canCreateOrder(Tenant $tenant): bool
    {
        $plan = $tenant->currentPlan();

        if (! $plan) {
            return false;
        }

        if ($plan->order_limit === null) {
            return true;
        }

        return $this->ordersUsedThisMonth($tenant) < $plan->order_limit;
    }

    public function isNearOrderLimit(Tenant $tenant): bool
    {
        $limit = $this->orderLimit($tenant);

        if ($limit === null || $limit <= 0) {
            return false;
        }

        $used = $this->ordersUsedThisMonth($tenant);

        return $used >= (int) ceil($limit * 0.8);
    }

    public function hasFeature(Tenant $tenant, string $feature): bool
    {
        return $tenant->currentPlan()?->hasFeature($feature) ?? false;
    }

    public function productCount(Tenant $tenant): int
    {
        return Product::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->count();
    }

    public function productLimit(Tenant $tenant): ?int
    {
        return $tenant->currentPlan()?->product_limit;
    }

    public function canAddProduct(Tenant $tenant): bool
    {
        $plan = $tenant->currentPlan();

        if (! $plan) {
            return false;
        }

        if ($plan->product_limit === null) {
            return true;
        }

        return $this->productCount($tenant) < $plan->product_limit;
    }
}
