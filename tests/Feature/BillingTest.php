<?php

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\PaymentSetting;
use App\Models\PaymentTransaction;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Billing\PaymentManager;
use App\Services\PlanLimiter;
use Database\Seeders\PlanSeeder;
use Illuminate\Support\Facades\Http;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;

beforeEach(function () {
    $this->seed(PlanSeeder::class);
});

test('mock checkout upgrades plan immediately and cancels previous active subscription', function () {
    config(['orderbhai.mock_payments' => true]);
    PaymentSetting::query()->create(['gateway' => 'mock', 'is_active' => true]);
    $freePlan = Plan::query()->where('slug', 'free')->firstOrFail();
    $basicPlan = Plan::query()->where('slug', 'basic')->firstOrFail();

    $tenant = Tenant::factory()->create();
    $oldSub = Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $freePlan->id,
        'starts_on' => now('Asia/Dhaka')->subDays(5)->toDateString(),
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    Order::factory()->count(50)->create([
        'tenant_id' => $tenant->id,
        'created_by' => $owner->id,
        'created_at' => now('Asia/Dhaka'),
    ]);

    expect(app(PlanLimiter::class)->canCreateOrder($tenant))->toBeFalse();

    $this->actingAs($owner)
        ->post("/billing/checkout/{$basicPlan->id}", ['payment_method' => 'mock'])
        ->assertRedirect('/billing');

    expect($oldSub->fresh()->status)->toBe('cancelled')
        ->and($tenant->fresh()->currentPlan()->slug)->toBe('basic')
        ->and(app(PlanLimiter::class)->canCreateOrder($tenant->fresh()))->toBeTrue();

    $newSub = Subscription::withoutGlobalScopes()
        ->where('tenant_id', $tenant->id)
        ->where('status', 'active')
        ->firstOrFail();

    expect($newSub->payment_reference)->toStartWith('MOCK-')
        ->and($newSub->ends_on)->not->toBeNull();
});

test('downgrading below current usage does not delete orders or users', function () {
    $freePlan = Plan::query()->where('slug', 'free')->firstOrFail();
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

    $tenant = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $proPlan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'ends_on' => now('Asia/Dhaka')->addMonth()->toDateString(),
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();
    User::factory()->forTenant($tenant, UserRole::Staff)->create();
    $product = Product::factory()->create(['tenant_id' => $tenant->id]);
    Order::factory()->count(55)->create([
        'tenant_id' => $tenant->id,
        'created_by' => $owner->id,
        'created_at' => now('Asia/Dhaka'),
    ]);

    $this->actingAs($owner)
        ->post("/billing/checkout/{$freePlan->id}")
        ->assertRedirect('/billing');

    expect($tenant->fresh()->currentPlan()->slug)->toBe('pro')
        ->and($tenant->fresh()->currentSubscription->scheduled_plan_id)->toBe($freePlan->id);
    $this->travelTo($tenant->fresh()->currentSubscription->ends_on->addDay()->midDay());
    $this->artisan('subscriptions:expire')->assertSuccessful();

    expect($tenant->fresh()->currentPlan()->slug)->toBe('free')
        ->and($tenant->users()->count())->toBe(2)
        ->and(Order::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count())->toBe(55)
        ->and($product->fresh())->not->toBeNull();
});

test('subscriptions:expire downgrades expired paid subscriptions to Free', function () {
    $basicPlan = Plan::query()->where('slug', 'basic')->firstOrFail();
    $tenant = Tenant::factory()->create();
    $expiredSub = Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $basicPlan->id,
        'starts_on' => now('Asia/Dhaka')->subMonths(2)->toDateString(),
        'ends_on' => now('Asia/Dhaka')->subDay()->toDateString(),
        'status' => 'active',
    ]);

    $this->artisan('subscriptions:expire')->assertSuccessful();

    expect($expiredSub->fresh()->status)->toBe('expired')
        ->and($tenant->fresh()->currentPlan()->slug)->toBe('free');
});

test('super admin can configure encrypted bKash and Stripe credentials while regular owners get 403', function () {
    $tenant = Tenant::factory()->create();
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();
    $admin = User::factory()->create(['is_super_admin' => true, 'tenant_id' => null, 'role' => null]);

    $this->actingAs($owner)->get('/admin/payments')->assertForbidden();
    $this->actingAs($owner)->put('/admin/payments', ['bkash_active' => '1'])->assertForbidden();

    // Missing credentials rejected when enabling gateway
    $this->actingAs($admin)->put('/admin/payments', [
        'bkash_active' => '1',
        'stripe_active' => '1',
    ])->assertSessionHasErrors(['bkash_active', 'stripe_active']);

    // Saving complete credentials succeeds & masks secrets in view
    $this->actingAs($admin)->put('/admin/payments', [
        'bkash_active' => '1',
        'bkash_sandbox' => '1',
        'bkash_app_key' => 'bkash-key-1234',
        'bkash_app_secret' => 'bkash-secret-5678',
        'bkash_username' => 'sandboxUser99',
        'bkash_password' => 'sandboxPass88',
        'bkash_callback_url' => 'https://merchant.example.com/billing/bkash/callback',
        'stripe_active' => '1',
        'stripe_sandbox' => '1',
        'stripe_public_key' => 'pk_test_1111abcd',
        'stripe_secret_key' => 'sk_test_2222wxyz',
        'mock_active' => '0',
    ])->assertRedirect('/admin/payments')->assertSessionHasNoErrors();

    $bkash = PaymentSetting::query()->where('gateway', 'bkash')->firstOrFail();
    $stripe = PaymentSetting::query()->where('gateway', 'stripe')->firstOrFail();

    expect($bkash->is_active)->toBeTrue()
        ->and($bkash->public_key)->toBe('bkash-key-1234')
        ->and($bkash->callback_url)->toBe('https://merchant.example.com/billing/bkash/callback')
        ->and($stripe->is_active)->toBeTrue()
        ->and($stripe->secret_key)->toBe('sk_test_2222wxyz');

    // Blank submission preserves saved encrypted keys while raw values never appear in HTML
    $this->actingAs($admin)->put('/admin/payments', [
        'bkash_active' => '1',
        'bkash_sandbox' => '0',
        'stripe_active' => '1',
        'stripe_sandbox' => '1',
        'mock_active' => '0',
    ])->assertRedirect('/admin/payments')->assertSessionHasNoErrors();

    expect($bkash->fresh()->is_sandbox)->toBeFalse()
        ->and($bkash->fresh()->public_key)->toBe('bkash-key-1234')
        ->and($stripe->fresh()->secret_key)->toBe('sk_test_2222wxyz');

    $this->actingAs($admin)->get('/admin/payments')
        ->assertOk()
        ->assertSee('••••••••1234')
        ->assertSee('••••••••wxyz')
        ->assertDontSee('bkash-secret-5678')
        ->assertDontSee('sk_test_2222wxyz');
});

test('shop owner can upgrade plan via bKash checkout callback and tenant isolation holds', function () {
    config(['app.url' => 'https://orderbhai.test']);
    $freePlan = Plan::query()->where('slug', 'free')->firstOrFail();
    $basicPlan = Plan::query()->where('slug', 'basic')->firstOrFail();

    PaymentSetting::query()->create([
        'gateway' => 'bkash',
        'is_active' => true,
        'is_sandbox' => true,
        'public_key' => 'app_key_test',
        'secret_key' => 'app_secret_test',
        'username' => 'merchant_user',
        'password' => 'merchant_pass',
    ]);
    PaymentSetting::query()->create(['gateway' => 'mock', 'is_active' => false]);

    $tenant = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $freePlan->id,
        'billing_terms' => ['balance' => 1250, 'periods' => []],
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    $otherTenant = Tenant::factory()->create();
    $otherOwner = User::factory()->forTenant($otherTenant, UserRole::Owner)->create();

    Http::fake([
        'https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized/checkout/token/grant' => Http::response([
            'statusCode' => '0000',
            'id_token' => 'bkash-token-xyz',
        ], 200),
        'https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized/checkout/create' => Http::response([
            'statusCode' => '0000',
            'paymentID' => 'TR0011TESTBKASH',
            'bkashURL' => 'https://sandbox.payment.bkash.com/redirect/TR0011TESTBKASH',
        ], 200),
        'https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized/checkout/execute' => Http::response([
            'statusCode' => '0000',
            'paymentID' => 'TR0011TESTBKASH',
            'trxID' => 'BK99887766',
            'transactionStatus' => 'Completed',
            'amount' => '486.50',
            'currency' => 'BDT',
        ], 200),
    ]);

    $this->actingAs($owner)
        ->get("/billing/checkout/{$basicPlan->id}")
        ->assertOk()
        ->assertSee('bKash')
        ->assertDontSee('Sandbox (Mock)');

    $this->actingAs($owner)
        ->post("/billing/checkout/{$basicPlan->id}", ['payment_method' => 'bkash'])
        ->assertRedirect('https://sandbox.payment.bkash.com/redirect/TR0011TESTBKASH');

    $tx = PaymentTransaction::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
    expect($tx->gateway)->toBe('bkash')
        ->and($tx->gateway_session_id)->toBe('TR0011TESTBKASH')
        ->and($tx->status)->toBe('pending');

    Http::assertSent(function ($request) {
        if (! str_contains($request->url(), '/tokenized/checkout/create')) {
            return false;
        }

        $callbackUrl = (string) ($request->data()['callbackURL'] ?? '');

        return $request->data()['amount'] === '486.50' && str_starts_with($callbackUrl, 'https://')
            && str_ends_with($callbackUrl, '/billing/bkash/callback');
    });

    // Foreign tenant cannot hit callback for another tenant's paymentID
    $this->actingAs($otherOwner)
        ->get('/billing/bkash/callback?paymentID=TR0011TESTBKASH&status=success')
        ->assertRedirect('/billing')
        ->assertSessionHasErrors('payment');

    expect($tenant->fresh()->currentPlan()->slug)->toBe('free');

    // Cancelled callback rejects cleanly
    $this->actingAs($owner)
        ->get('/billing/bkash/callback?paymentID=TR0011TESTBKASH&status=cancel')
        ->assertRedirect("/billing/checkout/{$basicPlan->id}");

    expect($tx->fresh()->status)->toBe('cancelled')
        ->and($tenant->fresh()->currentPlan()->slug)->toBe('free');

    // Valid execution callback upgrades subscription
    $tx->update(['status' => 'pending']);

    $this->actingAs($owner)
        ->get('/billing/bkash/callback?paymentID=TR0011TESTBKASH&status=success')
        ->assertRedirect('/billing');

    expect($tx->fresh()->status)->toBe('paid')
        ->and($tx->fresh()->transaction_id)->toBe('BK99887766')
        ->and($tenant->fresh()->currentPlan()->slug)->toBe('basic');

    $activeSub = Subscription::withoutGlobalScopes()
        ->where('tenant_id', $tenant->id)
        ->where('status', 'active')
        ->firstOrFail();

    expect($activeSub->payment_reference)->toBe('BKASH-BK99887766');
});

test('shop owner can upgrade plan via Stripe checkout session and callback verification', function () {
    $freePlan = Plan::query()->where('slug', 'free')->firstOrFail();
    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

    PaymentSetting::query()->create([
        'gateway' => 'stripe',
        'is_active' => true,
        'is_sandbox' => true,
        'public_key' => 'pk_test_dummy',
        'secret_key' => 'sk_test_dummy',
    ]);

    $tenant = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $freePlan->id,
        'billing_terms' => ['balance' => 1250, 'periods' => []],
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    $fakeStripeClient = new class implements ClientInterface
    {
        public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null): array
        {
            if ($method === 'post' && str_contains($absUrl, '/v1/checkout/sessions')) {
                expect((int) $params['line_items'][0]['price_data']['unit_amount'])->toBe(98650);

                return [
                    json_encode([
                        'id' => 'cs_test_stripe999',
                        'object' => 'checkout.session',
                        'url' => 'https://checkout.stripe.com/c/pay/cs_test_stripe999',
                        'payment_status' => 'unpaid',
                    ]),
                    200,
                    [],
                ];
            }

            if ($method === 'get' && str_contains($absUrl, '/v1/checkout/sessions/cs_test_stripe999')) {
                return [
                    json_encode([
                        'id' => 'cs_test_stripe999',
                        'object' => 'checkout.session',
                        'payment_status' => 'paid',
                        'payment_intent' => 'pi_test_778899',
                        'amount_total' => 98650,
                        'currency' => 'bdt',
                    ]),
                    200,
                    [],
                ];
            }

            return [json_encode(['error' => ['message' => 'Unexpected request']]), 400, []];
        }
    };

    ApiRequestor::setHttpClient($fakeStripeClient);

    try {
        $this->actingAs($owner)
            ->post("/billing/checkout/{$proPlan->id}", ['payment_method' => 'stripe'])
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_stripe999');

        $tx = PaymentTransaction::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
        expect($tx->gateway)->toBe('stripe')
            ->and($tx->gateway_session_id)->toBe('cs_test_stripe999');

        // Tampered session_id rejected
        $this->actingAs($owner)
            ->get("/billing/stripe/callback/{$tx->merchant_invoice}?session_id=cs_wrong")
            ->assertRedirect("/billing/checkout/{$proPlan->id}");

        expect($tenant->fresh()->currentPlan()->slug)->toBe('free');

        // Valid session verified via Stripe SDK activates subscription
        $this->actingAs($owner)
            ->get("/billing/stripe/callback/{$tx->merchant_invoice}?session_id=cs_test_stripe999")
            ->assertRedirect('/billing');

        expect($tx->fresh()->status)->toBe('paid')
            ->and($tx->fresh()->transaction_id)->toBe('pi_test_778899')
            ->and($tenant->fresh()->currentPlan()->slug)->toBe('pro');

        $activeSub = Subscription::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->firstOrFail();

        expect($activeSub->payment_reference)->toBe('STRIPE-pi_test_778899');
    } finally {
        ApiRequestor::setHttpClient(null);
    }
});

test('bKash checkout uses admin callback_url override when configured', function () {
    $freePlan = Plan::query()->where('slug', 'free')->firstOrFail();
    $basicPlan = Plan::query()->where('slug', 'basic')->firstOrFail();

    PaymentSetting::query()->create([
        'gateway' => 'bkash',
        'is_active' => true,
        'is_sandbox' => true,
        'public_key' => 'app_key_test',
        'secret_key' => 'app_secret_test',
        'username' => 'merchant_user',
        'password' => 'merchant_pass',
        'callback_url' => 'https://custom.orderbhai.test/billing/bkash/callback',
    ]);
    PaymentSetting::query()->create(['gateway' => 'mock', 'is_active' => false]);

    $tenant = Tenant::factory()->create();
    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $freePlan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'status' => 'active',
    ]);
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    Http::fake([
        '*/tokenized/checkout/token/grant' => Http::response([
            'id_token' => 'bkash-token-override',
        ], 200),
        '*/tokenized/checkout/create' => Http::response([
            'paymentID' => 'TR0022CUSTOMCB',
            'bkashURL' => 'https://sandbox.payment.bkash.com/redirect/TR0022CUSTOMCB',
            'statusCode' => '0000',
        ], 200),
    ]);

    $this->actingAs($owner)
        ->post("/billing/checkout/{$basicPlan->id}", ['payment_method' => 'bkash'])
        ->assertRedirect('https://sandbox.payment.bkash.com/redirect/TR0022CUSTOMCB');

    Http::assertSent(function ($request) {
        return str_contains($request->url(), '/tokenized/checkout/create')
            && ($request->data()['callbackURL'] ?? null) === 'https://custom.orderbhai.test/billing/bkash/callback';
    });
});

test('mock upgrades require both deployment and admin opt-in outside production', function () {
    $tenant = Tenant::factory()->create();
    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();
    $plan = Plan::where('slug', 'basic')->firstOrFail();
    $url = "/billing/checkout/{$plan->id}";
    config(['orderbhai.mock_payments' => false]);
    $this->actingAs($owner)->post($url)->assertSessionHasErrors('payment');
    PaymentSetting::query()->create(['gateway' => 'mock', 'is_active' => true]);
    $this->post($url, ['payment_method' => 'mock'])->assertSessionHasErrors('payment');
    config(['orderbhai.mock_payments' => true]);
    $this->app->detectEnvironment(fn () => 'production');
    expect(app(PaymentManager::class)->availableGateways())->not->toHaveKey('mock');
    expect(PaymentTransaction::count())->toBe(0);
});
