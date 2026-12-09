<?php

namespace App\Console\Commands;

use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire';

    protected $description = 'Downgrade expired paid subscriptions to the Free plan.';

    public function handle(): int
    {
        $freePlan = Plan::query()->where('slug', 'free')->first();
        if (! $freePlan) {
            $this->warn('Free plan not found.');

            return self::SUCCESS;
        }

        $today = now('Asia/Dhaka')->toDateString();

        $expired = Subscription::withoutGlobalScopes()
            ->where('status', 'active')
            ->whereNotNull('ends_on')
            ->where('ends_on', '<', $today)
            ->get();

        foreach ($expired as $subscription) {
            DB::transaction(function () use ($subscription, $freePlan, $today) {
                $subscription->update(['status' => 'expired']);

                Subscription::withoutGlobalScopes()->create([
                    'tenant_id' => $subscription->tenant_id,
                    'plan_id' => $freePlan->id,
                    'starts_on' => $today,
                    'ends_on' => null,
                    'status' => 'active',
                    'payment_reference' => 'AUTO-EXPIRED',
                ]);
            });
        }

        $this->info("Expired {$expired->count()} subscription(s).");

        return self::SUCCESS;
    }
}
