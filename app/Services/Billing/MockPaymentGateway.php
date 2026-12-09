<?php

namespace App\Services\Billing;

use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Support\Str;

class MockPaymentGateway implements PaymentGateway
{
    public function charge(Tenant $tenant, Plan $plan): string
    {
        return 'MOCK-'.strtoupper(Str::random(8));
    }
}
