<?php

namespace App\Services;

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

    public function hasFeature(Tenant $tenant, string $feature): bool
    {
        return $tenant->currentPlan()?->hasFeature($feature) ?? false;
    }
}
