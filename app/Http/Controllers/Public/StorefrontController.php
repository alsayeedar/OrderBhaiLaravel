<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\PlaceStorefrontOrderRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\OrderService;
use App\Services\PlanLimiter;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly PlanLimiter $planLimiter,
        private readonly TenantContext $tenantContext,
    ) {}

    public function show(Request $request, Tenant $tenant): View
    {
        abort_unless($tenant->canServeStorefront($this->planLimiter), 404);

        return $this->withStorefrontTenant($tenant, function () use ($request, $tenant) {
            $products = Product::query()
                ->where('is_active', true)
                ->orderByRaw('CASE WHEN stock_qty > 0 THEN 0 ELSE 1 END')
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'photo_path', 'price', 'stock_qty']);

            $challenge = $this->ensureCaptchaChallenge($request, $tenant);

            return view('storefront.show', [
                'tenant' => $tenant,
                'products' => $products,
                'canAcceptOrders' => $this->planLimiter->canCreateOrder($tenant),
                'captchaQuestion' => "{$challenge['a']} + {$challenge['b']}",
            ]);
        });
    }

    public function refreshCaptcha(Request $request, Tenant $tenant): JsonResponse
    {
        abort_unless($tenant->canServeStorefront($this->planLimiter), 404);

        $challenge = $this->rotateCaptchaChallenge($request, $tenant);

        return response()->json([
            'question' => "{$challenge['a']} + {$challenge['b']}",
        ]);
    }

    public function storeOrder(PlaceStorefrontOrderRequest $request, Tenant $tenant): RedirectResponse
    {
        abort_unless($tenant->canServeStorefront($this->planLimiter), 404);

        return $this->withStorefrontTenant($tenant, function () use ($request, $tenant) {
            $validated = $request->validated();

            $deliveryCharge = $validated['delivery_zone'] === 'inside_dhaka'
                ? (float) $tenant->storefront_delivery_inside_dhaka
                : (float) $tenant->storefront_delivery_outside_dhaka;

            $order = $this->orderService->create(
                $tenant,
                null,
                [
                    'customer_phone' => $validated['customer_phone'],
                    'customer_name' => $validated['customer_name'],
                    'customer_address' => $validated['customer_address'],
                    'items' => $validated['items'],
                    'delivery_charge' => $deliveryCharge,
                    'discount' => 0,
                    'advance_paid' => 0,
                    'notes' => $validated['notes'] ?? null,
                ],
                'storefront',
            );

            $request->session()->forget("storefront_captcha.{$tenant->id}");

            $confirmationUrl = URL::temporarySignedRoute(
                'storefront.confirmation',
                now()->addHours(24),
                ['tenant' => $tenant, 'orderNumber' => $order->order_number],
            );

            return redirect()->to($confirmationUrl);
        });
    }

    public function confirmation(Request $request, Tenant $tenant, string $orderNumber): View
    {
        abort_unless($tenant->canServeStorefront($this->planLimiter), 404);

        return $this->withStorefrontTenant($tenant, function () use ($tenant, $orderNumber) {
            $order = Order::withoutGlobalScopes()
                ->with(['customer', 'items'])
                ->where('tenant_id', $tenant->id)
                ->where('order_number', $orderNumber)
                ->firstOrFail();

            return view('storefront.confirmation', [
                'tenant' => $tenant,
                'order' => $order,
            ]);
        });
    }

    private function withStorefrontTenant(Tenant $tenant, callable $callback): mixed
    {
        $previousId = $this->tenantContext->id();
        $this->tenantContext->set($tenant->id);

        try {
            return $callback();
        } finally {
            $this->tenantContext->set($previousId);
        }
    }

    /**
     * @return array{a: int, b: int, answer: int}
     */
    private function ensureCaptchaChallenge(Request $request, Tenant $tenant): array
    {
        $sessionKey = "storefront_captcha.{$tenant->id}";
        $existing = $request->session()->get($sessionKey);

        if (is_array($existing) && isset($existing['a'], $existing['b'], $existing['answer'])) {
            return $existing;
        }

        return $this->rotateCaptchaChallenge($request, $tenant);
    }

    /**
     * @return array{a: int, b: int, answer: int}
     */
    private function rotateCaptchaChallenge(Request $request, Tenant $tenant): array
    {
        $a = random_int(1, 9);
        $b = random_int(1, 9);
        $challenge = [
            'a' => $a,
            'b' => $b,
            'answer' => $a + $b,
        ];

        $request->session()->put("storefront_captcha.{$tenant->id}", $challenge);

        return $challenge;
    }
}
