<?php

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(PlanSeeder::class);
    Storage::fake('public');
});

function makeShopWithPlan(string $planSlug = 'basic', bool $storefrontEnabled = true, string $status = 'active'): array
{
    $plan = Plan::query()->where('slug', $planSlug)->firstOrFail();
    $tenant = Tenant::factory()->create([
        'status' => $status,
        'storefront_enabled' => $storefrontEnabled,
        'storefront_tagline' => 'Handcrafted fashion from Dhaka',
        'storefront_delivery_inside_dhaka' => 70,
        'storefront_delivery_outside_dhaka' => 130,
    ]);

    Subscription::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'plan_id' => $plan->id,
        'starts_on' => now('Asia/Dhaka')->toDateString(),
        'ends_on' => null,
        'status' => 'active',
    ]);

    $owner = User::factory()->forTenant($tenant, UserRole::Owner)->create();

    return [$tenant, $owner];
}

test('shop owner can upload, replace, and remove a product photo', function () {
    [$tenant, $owner] = makeShopWithPlan('free', false);

    $this->actingAs($owner)->post('/products', [
        'name' => 'Jamdani Saree',
        'sku' => 'JD-001',
        'price' => 3500,
        'stock_qty' => 5,
        'low_stock_threshold' => 2,
        'is_active' => '1',
        'photo' => UploadedFile::fake()->image('jamdani.jpg', 400, 400),
    ])->assertRedirect('/products');

    $product = Product::withoutGlobalScopes()->where('tenant_id', $tenant->id)->firstOrFail();
    $firstPath = $product->photo_path;

    expect($firstPath)->not->toBeNull()
        ->and($firstPath)->toStartWith("tenants/{$tenant->id}/products/");
    Storage::disk('public')->assertExists($firstPath);

    $this->actingAs($owner)->get('/products')
        ->assertOk()
        ->assertSee($product->photoUrl());

    // Replace photo
    $this->actingAs($owner)->put("/products/{$product->id}", [
        'name' => 'Jamdani Saree',
        'sku' => 'JD-001',
        'price' => 3500,
        'stock_qty' => 5,
        'low_stock_threshold' => 2,
        'is_active' => '1',
        'photo' => UploadedFile::fake()->image('jamdani-v2.webp', 400, 400),
    ])->assertRedirect('/products');

    $secondPath = $product->fresh()->photo_path;
    expect($secondPath)->not->toBe($firstPath);
    Storage::disk('public')->assertMissing($firstPath);
    Storage::disk('public')->assertExists($secondPath);

    // Remove photo
    $this->actingAs($owner)->put("/products/{$product->id}", [
        'name' => 'Jamdani Saree',
        'sku' => 'JD-001',
        'price' => 3500,
        'stock_qty' => 5,
        'low_stock_threshold' => 2,
        'is_active' => '1',
        'remove_photo' => '1',
    ])->assertRedirect('/products');

    expect($product->fresh()->photo_path)->toBeNull();
    Storage::disk('public')->assertMissing($secondPath);
});

test('free plan owners cannot enable storefront while basic and pro owners can toggle settings', function () {
    [$freeTenant, $freeOwner] = makeShopWithPlan('free', false);
    [$basicTenant, $basicOwner] = makeShopWithPlan('basic', false);
    $staff = User::factory()->forTenant($basicTenant, UserRole::Staff)->create();

    $this->actingAs($freeOwner)->put('/settings/storefront', [
        'storefront_enabled' => '1',
        'storefront_delivery_inside_dhaka' => 60,
        'storefront_delivery_outside_dhaka' => 120,
    ])->assertForbidden();

    $this->actingAs($staff)->put('/settings/storefront', [
        'storefront_enabled' => '1',
        'storefront_delivery_inside_dhaka' => 60,
        'storefront_delivery_outside_dhaka' => 120,
    ])->assertForbidden();

    $this->actingAs($basicOwner)->put('/settings/storefront', [
        'storefront_enabled' => '1',
        'storefront_tagline' => 'Fast COD across BD',
        'storefront_delivery_inside_dhaka' => 65,
        'storefront_delivery_outside_dhaka' => 125,
    ])->assertRedirect('/settings');

    $basicTenant->refresh();
    expect($basicTenant->storefront_enabled)->toBeTrue()
        ->and($basicTenant->storefront_tagline)->toBe('Fast COD across BD')
        ->and($basicTenant->storefront_delivery_inside_dhaka)->toBe('65.00');

    $this->actingAs($basicOwner)
        ->get('/settings?tab=storefront')
        ->assertOk()
        ->assertSee('data-copy-url="'.route('storefront.show', $basicTenant).'"', false)
        ->assertDontSee('@js(', false);
});

test('public storefront returns 404 when plan lacks feature, toggle is disabled, or shop is suspended', function () {
    [$freeTenant] = makeShopWithPlan('free', true);
    [$disabledTenant] = makeShopWithPlan('basic', false);
    [$suspendedTenant] = makeShopWithPlan('pro', true, 'suspended');
    [$liveTenant] = makeShopWithPlan('basic', true);

    Product::factory()->create([
        'tenant_id' => $liveTenant->id,
        'name' => 'Live Cotton Kurti',
        'is_active' => true,
        'stock_qty' => 6,
    ]);
    Product::factory()->create([
        'tenant_id' => $liveTenant->id,
        'name' => 'Hidden Inactive Kurti',
        'is_active' => false,
        'stock_qty' => 6,
    ]);
    Product::factory()->create([
        'tenant_id' => $freeTenant->id,
        'name' => 'Foreign Shop Bag',
        'is_active' => true,
        'stock_qty' => 6,
    ]);

    $this->get("/shop/{$freeTenant->slug}")->assertNotFound();
    $this->get("/shop/{$disabledTenant->slug}")->assertNotFound();
    $this->get("/shop/{$suspendedTenant->slug}")->assertNotFound();

    $this->get("/shop/{$liveTenant->slug}")
        ->assertOk()
        ->assertSee($liveTenant->shop_name)
        ->assertSee('Live Cotton Kurti')
        ->assertSee('Verify you are human:')
        ->assertSee('openZoom(product)')
        ->assertSee('Close zoom view')
        ->assertDontSee('Hidden Inactive Kurti')
        ->assertDontSee('Foreign Shop Bag');
});

test('storefront checkout enforces mathematical captcha, tenant scoping, and creates pending COD order', function () {
    [$tenant] = makeShopWithPlan('basic', true);
    [$otherTenant] = makeShopWithPlan('basic', true);

    $product = Product::factory()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Silk Scarf',
        'price' => 800,
        'stock_qty' => 10,
        'is_active' => true,
    ]);

    $otherProduct = Product::factory()->create([
        'tenant_id' => $otherTenant->id,
        'name' => 'Other Shop Item',
        'price' => 500,
        'stock_qty' => 10,
        'is_active' => true,
    ]);

    // Load page to initialize math challenge in session
    $this->get("/shop/{$tenant->slug}")->assertOk();
    $challenge = session("storefront_captcha.{$tenant->id}");
    expect($challenge)->toBeArray()->toHaveKeys(['a', 'b', 'answer']);

    // Wrong math answer fails cleanly and clears challenge
    $this->post("/shop/{$tenant->slug}/orders", [
        'customer_phone' => '01712345678',
        'customer_name' => 'Tasnim Jahan',
        'customer_address' => 'Road 7, Dhanmondi, Dhaka',
        'delivery_zone' => 'inside_dhaka',
        'items' => [['product_id' => $product->id, 'quantity' => 2]],
        'captcha_answer' => $challenge['answer'] + 5,
    ])->assertSessionHasErrors('captcha_answer');

    expect(session("storefront_captcha.{$tenant->id}"))->toBeNull();

    // Refresh endpoint rotates challenge cleanly
    $refreshResponse = $this->postJson("/shop/{$tenant->slug}/captcha")
        ->assertOk()
        ->assertJsonStructure(['question']);

    $newChallenge = session("storefront_captcha.{$tenant->id}");
    expect($refreshResponse->json('question'))->toBe("{$newChallenge['a']} + {$newChallenge['b']}");

    // Foreign product is rejected even with valid captcha
    $this->post("/shop/{$tenant->slug}/orders", [
        'customer_phone' => '01712345678',
        'customer_name' => 'Tasnim Jahan',
        'customer_address' => 'Road 7, Dhanmondi, Dhaka',
        'delivery_zone' => 'inside_dhaka',
        'items' => [['product_id' => $otherProduct->id, 'quantity' => 1]],
        'captcha_answer' => $newChallenge['answer'],
    ])->assertSessionHasErrors('items.0.product_id');

    // Valid submission creates pending storefront order with server-computed delivery charge
    $response = $this->post("/shop/{$tenant->slug}/orders", [
        'customer_phone' => '+8801712345678',
        'customer_name' => 'Tasnim Jahan',
        'customer_address' => 'Road 7, Dhanmondi, Dhaka',
        'delivery_zone' => 'outside_dhaka',
        'delivery_charge' => 0, // ignored
        'items' => [['product_id' => $product->id, 'quantity' => 2]],
        'captcha_answer' => $newChallenge['answer'],
    ])->assertRedirect();

    $order = $tenant->orders()->withoutGlobalScopes()->firstOrFail();

    expect($order->source)->toBe('storefront')
        ->and($order->created_by)->toBeNull()
        ->and($order->status)->toBe(OrderStatus::Pending)
        ->and($order->subtotal)->toBe('1600.00')
        ->and($order->delivery_charge)->toBe('130.00')
        ->and($order->cod_amount)->toBe('1730.00')
        ->and($product->fresh()->stock_qty)->toBe(10);

    // Captcha cannot be replayed after successful checkout
    expect(session("storefront_captcha.{$tenant->id}"))->toBeNull();

    // Signed confirmation URL works; unsigned URL is forbidden
    $order->customer->update(['name' => 'Later customer name', 'address' => 'Later address']);
    $signedLocation = $response->headers->get('Location');
    $this->get($signedLocation)
        ->assertOk()
        ->assertSee($order->order_number)
        ->assertSee('Tasnim Jahan')
        ->assertSee('Road 7, Dhanmondi, Dhaka')
        ->assertDontSee('Later address')
        ->assertSee('1,730');

    $this->get("/shop/{$tenant->slug}/orders/{$order->order_number}/confirmation")
        ->assertForbidden();
});

test('products page shows order link builder for staff and owners only when storefront is enabled', function () {
    [$freeTenant, $freeOwner] = makeShopWithPlan('free', false);
    Product::factory()->create(['tenant_id' => $freeTenant->id, 'is_active' => true, 'stock_qty' => 5]);

    $this->actingAs($freeOwner)->get('/products')
        ->assertOk()
        ->assertDontSee('Create order link')
        ->assertDontSee('Copy link');

    [$liveTenant, $liveOwner] = makeShopWithPlan('basic', true);
    $staff = User::factory()->forTenant($liveTenant, UserRole::Staff)->create();
    $packer = User::factory()->forTenant($liveTenant, UserRole::Packer)->create();
    $inStock = Product::factory()->create(['tenant_id' => $liveTenant->id, 'name' => 'Ready Tote', 'is_active' => true, 'stock_qty' => 4]);

    $expectedQuickUrl = route('storefront.show', $liveTenant).'?items='.$inStock->id.':1';

    $this->actingAs($liveOwner)->get('/products')
        ->assertOk()
        ->assertSee('Create order link')
        ->assertSee($expectedQuickUrl);

    $this->actingAs($staff)->get('/products')
        ->assertOk()
        ->assertSee('Create order link')
        ->assertSee($expectedQuickUrl);

    $this->actingAs($packer)->get('/products')
        ->assertOk()
        ->assertDontSee('Create order link')
        ->assertDontSee('Copy link');

    // Turning storefront off hides link tools
    $liveTenant->update(['storefront_enabled' => false]);
    $this->actingAs($liveOwner->fresh())->get('/products')
        ->assertOk()
        ->assertDontSee('Create order link')
        ->assertDontSee('Copy link');
});

test('storefront preselects valid items from url query, clamps stock, and ignores foreign ids', function () {
    [$tenant] = makeShopWithPlan('basic', true);
    [$otherTenant] = makeShopWithPlan('basic', true);

    $inStock = Product::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Katan Sharee', 'is_active' => true, 'stock_qty' => 3]);
    $outOfStock = Product::factory()->create(['tenant_id' => $tenant->id, 'name' => 'Sold Out Shawl', 'is_active' => true, 'stock_qty' => 0]);
    $foreign = Product::factory()->create(['tenant_id' => $otherTenant->id, 'name' => 'Secret Item', 'is_active' => true, 'stock_qty' => 9]);

    $response = $this->get("/shop/{$tenant->slug}?items={$inStock->id}:10,{$outOfStock->id}:1,{$foreign->id}:2");

    $response->assertOk()
        ->assertViewHas('preselectedCart', [(string) $inStock->id => 3])
        ->assertViewHas('autoScrollToOrderForm', true)
        ->assertSee('Some pre-selected items are out of stock')
        ->assertSee('Sold Out Shawl')
        ->assertDontSee('Secret Item');
});
