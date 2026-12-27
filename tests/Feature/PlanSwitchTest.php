<?php

use App\Enums\UserRole;
use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\SubscriptionService;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-04-01 12:00', 'Asia/Dhaka'));
    $this->seed(PlanSeeder::class);
    config(['orderbhai.mock_payments' => true]);
    PaymentSetting::create(['gateway' => 'mock', 'is_active' => true]);
    $this->shop = Tenant::factory()->create();
    $this->owner = User::factory()->forTenant($this->shop, UserRole::Owner)->create();
    $this->actingAs($this->owner);
    $this->basic = Plan::whereSlug('basic')->firstOrFail();
    $this->pro = Plan::whereSlug('pro')->firstOrFail();
    $this->billing = app(SubscriptionService::class);
    $this->pay = fn ($plan) => $this->post("/billing/checkout/{$plan->id}", ['payment_method' => 'mock'])->assertRedirect('/billing');
});

test('paid downgrade is reversible and stays on Free until owner pays', function () {
    ($this->pay)($this->pro);
    $url = "/billing/checkout/{$this->basic->id}";
    $this->get($url)->assertOk()->assertSee('Nothing is charged today');
    $this->post($url)->assertRedirect('/billing');
    $this->get('/billing')->assertOk()->assertSee('Cancel scheduled change');
    $this->delete('/billing/scheduled')->assertRedirect('/billing');
    expect($this->shop->fresh()->currentSubscription->scheduled_plan_id)->toBeNull();
    $this->post($url);
    $this->travel(29)->days();
    $this->artisan('subscriptions:expire')->assertSuccessful();
    expect($this->shop->fresh()->currentPlan()->slug)->toBe('pro');
    $this->travel(1)->day();
    $this->get('/billing')->assertOk()->assertSee('Complete checkout');
    $this->artisan('subscriptions:expire')->assertSuccessful();
    expect($this->shop->fresh()->currentPlan()->slug)->toBe('free')
        ->and(PaymentTransaction::count())->toBe(1)
        ->and(Subscription::count())->toBe(2);
    ($this->pay)($this->basic);
    expect($this->shop->fresh()->currentPlan()->slug)->toBe('basic')
        ->and($this->shop->fresh()->currentSubscription->scheduled_plan_id)->toBeNull()
        ->and(PaymentTransaction::latest('id')->first()->amount_bdt)->toBe('499.00');
});

test('renewal extends from expiry and an upgrade credits both periods at their paid prices', function () {
    ($this->pay)($this->basic);
    $this->travel(15)->days();
    $this->get('/billing')->assertOk()->assertSee('Renew plan');
    ($this->pay)($this->basic);
    expect($this->shop->fresh()->currentSubscription->ends_on->toDateString())->toBe('2026-05-31');
    $this->basic->update(['price_bdt' => 650]);
    $url = "/billing/checkout/{$this->pro->id}";
    $this->get($url)->assertOk()->assertSee('Credit applied')->assertSee('250.50');
    ($this->pay)($this->pro);
    expect(PaymentTransaction::latest('id')->first()->amount_bdt)->toBe('250.50')
        ->and(Subscription::whereStatus('active')->count())->toBe(1)
        ->and($this->shop->fresh()->currentSubscription->ends_on->toDateString())->toBe('2026-05-15');
});

test('stale forms, mismatched payments and late callbacks cannot replace a newer plan', function () {
    $this->post("/billing/checkout/{$this->pro->id}", ['preview' => 'stale', 'payment_method' => 'mock'])
        ->assertSessionHasErrors('payment');
    $begin = fn () => $this->billing->begin($this->shop, $this->pro, $this->owner->id, 'stripe', ['stripe' => []], null);
    $late = $begin();
    $wrong = $begin();
    expect($this->billing->settle($wrong, 'wrong', 1, 'BDT', []))->toBeFalse()
        ->and($wrong->fresh()->status)->toBe('review');
    ($this->pay)($this->basic);
    expect($this->billing->settle($late, 'late', 99900, 'bdt', []))->toBeFalse()
        ->and($late->fresh()->status)->toBe('review')
        ->and($this->shop->fresh()->currentPlan()->slug)->toBe('basic');
});

test('admin grants have no cash credit and month end never overflows into March', function () {
    $this->travelTo(Carbon::parse('2026-01-31 12:00', 'Asia/Dhaka'));
    $this->billing->grant($this->shop, $this->basic, 10);
    ($this->pay)($this->pro);
    expect(PaymentTransaction::first()->amount_bdt)->toBe('999.00')
        ->and($this->shop->fresh()->currentSubscription->ends_on->toDateString())->toBe('2026-02-27');
});

test('legacy receipts supply credit and replayed payments do not add subscriptions', function () {
    $sub = Subscription::create(['tenant_id' => $this->shop->id, 'plan_id' => $this->basic->id,
        'status' => 'active', 'starts_on' => '2026-04-01', 'ends_on' => '2026-04-30', 'payment_reference' => 'BKASH-OLD']);
    PaymentTransaction::create(['tenant_id' => $this->shop->id, 'plan_id' => $this->basic->id,
        'user_id' => $this->owner->id, 'gateway' => 'bkash', 'merchant_invoice' => 'legacy',
        'transaction_id' => 'OLD', 'amount_bdt' => '450', 'status' => 'paid']);
    $this->travel(15)->days();
    $quote = $this->billing->quote($sub, $this->pro);
    expect($quote['credit'])->toBe(22500);
    $this->post("/billing/checkout/{$this->pro->id}", ['payment_method' => 'mock',
        'preview' => hash('sha256', json_encode($quote))])->assertRedirect('/billing');
    $paid = PaymentTransaction::latest('id')->first();
    expect($paid->amount_bdt)->toBe('774.00')
        ->and($this->billing->settle($paid, $paid->transaction_id, 77400, 'BDT', []))->toBeTrue()
        ->and(Subscription::count())->toBe(2);
});

test('excess credit survives a zero due upgrade and expiry', function () {
    ($this->pay)($this->basic);
    ($this->pay)($this->basic);
    ($this->pay)($this->basic);
    ($this->pay)($this->pro);
    expect(PaymentTransaction::count())->toBe(3)
        ->and($this->shop->fresh()->currentSubscription->billing_terms['balance'])->toBe(49800);
    $this->travel(31)->days();
    $this->artisan('subscriptions:expire')->assertSuccessful();
    ($this->pay)($this->basic);
    expect(PaymentTransaction::latest('id')->first()->amount_bdt)->toBe('1.00');
});
