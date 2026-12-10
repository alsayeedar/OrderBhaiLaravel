<?php

namespace App\Http\Controllers\Shop;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\StoreProductRequest;
use App\Http\Requests\Shop\UpdateProductRequest;
use App\Models\Product;
use App\Services\PlanLimiter;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly PlanLimiter $planLimiter) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $search = trim((string) $request->query('search', ''));
        $user = $request->user();
        $tenant = $user->tenant;

        $products = Product::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $canGenerateStorefrontLink = $tenant !== null
            && $tenant->canServeStorefront($this->planLimiter)
            && $user->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Staff);

        $shareableProducts = $canGenerateStorefrontLink
            ? Product::query()
                ->where('is_active', true)
                ->where('stock_qty', '>', 0)
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'photo_path', 'price', 'stock_qty'])
                ->map(fn (Product $item) => [
                    'id' => (string) $item->id,
                    'name' => $item->name,
                    'sku' => $item->sku ?? '',
                    'photo_url' => $item->photoUrl(),
                    'price' => (float) $item->price,
                    'stock_qty' => (int) $item->stock_qty,
                ])
                ->values()
            : collect();

        return view('products.index', [
            'products' => $products,
            'search' => $search,
            'canGenerateStorefrontLink' => $canGenerateStorefrontLink,
            'storefrontBaseUrl' => $canGenerateStorefrontLink ? route('storefront.show', $tenant) : null,
            'shareableProducts' => $shareableProducts,
            'canAddProduct' => $tenant ? $this->planLimiter->canAddProduct($tenant) : false,
            'productCount' => $tenant ? $this->planLimiter->productCount($tenant) : 0,
            'productLimit' => $tenant ? $this->planLimiter->productLimit($tenant) : null,
            'plan' => $tenant?->currentPlan(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Product::class);

        $tenant = $request->user()->tenant;

        return view('products.create', [
            'canAddProduct' => $this->planLimiter->canAddProduct($tenant),
            'productCount' => $this->planLimiter->productCount($tenant),
            'productLimit' => $this->planLimiter->productLimit($tenant),
            'plan' => $tenant->currentPlan(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $tenant = $request->user()->tenant;
        if (! $this->planLimiter->canAddProduct($tenant)) {
            $planName = $tenant->currentPlan()?->name ?? 'Free';
            $limit = $this->planLimiter->productLimit($tenant) ?? 0;

            throw ValidationException::withMessages([
                'plan_limit' => "Your {$planName} plan limit of {$limit} products is reached. Upgrade your plan to add more products.",
            ]);
        }

        $data = $request->safe()->except(['photo']);
        $data['is_active'] = $request->boolean('is_active', true);

        if ($request->hasFile('photo')) {
            $tenantId = $request->user()->tenant_id;
            $data['photo_path'] = $request->file('photo')->store("tenants/{$tenantId}/products", 'public');
        }

        $product = Product::query()->create($data);

        return redirect()
            ->route('products.index')
            ->with('toast', __(':name added to products.', ['name' => $product->name]));
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        return view('products.edit', ['product' => $product]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $data = $request->safe()->except(['photo', 'remove_photo']);
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('photo')) {
            $this->deleteStoredPhoto($product->photo_path);
            $tenantId = $request->user()->tenant_id;
            $data['photo_path'] = $request->file('photo')->store("tenants/{$tenantId}/products", 'public');
        } elseif ($request->boolean('remove_photo')) {
            $this->deleteStoredPhoto($product->photo_path);
            $data['photo_path'] = null;
        }

        $product->update($data);

        return redirect()
            ->route('products.index')
            ->with('toast', __(':name updated.', ['name' => $product->name]));
    }

    public function toggle(Product $product): RedirectResponse
    {
        $this->authorize('update', $product);

        $product->update(['is_active' => ! $product->is_active]);

        $state = $product->is_active ? 'activated' : 'deactivated';

        return redirect()
            ->route('products.index')
            ->with('toast', __(':name :state.', ['name' => $product->name, 'state' => $state]));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorize('delete', $product);

        $name = $product->name;
        $this->deleteStoredPhoto($product->photo_path);
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('toast', __(':name deleted.', ['name' => $name]));
    }

    private function deleteStoredPhoto(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
