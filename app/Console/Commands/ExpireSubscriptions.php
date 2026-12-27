<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Services\Billing\SubscriptionService;
use Illuminate\Console\Command;

class ExpireSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire';

    protected $description = 'Downgrade expired paid subscriptions to the Free plan.';

    public function handle(SubscriptionService $billing): int
    {
        $count = 0;
        $expired = Subscription::withoutGlobalScopes()
            ->where('status', 'active')
            ->where('ends_on', '<', today('Asia/Dhaka')->toDateString())
            ->lazyById();

        foreach ($expired as $subscription) {
            if ($billing->expire($subscription->tenant_id)) {
                $count++;
            }
        }

        $this->info("Expired {$count} subscription(s).");

        return self::SUCCESS;
    }
}
