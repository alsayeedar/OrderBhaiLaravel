<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\Tenant;

interface PaymentGateway
{
    /**
     * Charge or authorize a plan switch and return a payment reference.
     */
    public function charge(Tenant $tenant, Plan $plan): string;
}
