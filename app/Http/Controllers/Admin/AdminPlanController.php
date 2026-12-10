<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePlanRequest;
use App\Http\Requests\Admin\UpdatePlanRequest;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminPlanController extends Controller
{
    public function index(): View
    {
        $plans = Plan::query()
            ->withCount([
                'subscriptions as active_shops_count' => fn ($query) => $query
                    ->withoutGlobalScopes()
                    ->where('status', 'active'),
            ])
            ->orderBy('price_bdt')
            ->get();

        return view('admin.plans.index', [
            'plans' => $plans,
        ]);
    }

    public function store(StorePlanRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $plan = Plan::query()->create([
            'name' => $validated['name'],
            'slug' => Str::lower($validated['slug']),
            'price_bdt' => $validated['price_bdt'],
            'order_limit' => $validated['order_limit'],
            'product_limit' => $validated['product_limit'],
            'user_limit' => $validated['user_limit'],
            'features' => [
                'courier' => $request->boolean('feature_courier'),
                'reports' => $request->boolean('feature_reports'),
                'storefront' => $request->boolean('feature_storefront'),
            ],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.plans.index')
            ->with('active_tab', 'plans')
            ->with('toast', __("Plan {$plan->name} created."));
    }

    public function edit(Plan $plan): View
    {
        $activeShopsCount = $plan->subscriptions()
            ->withoutGlobalScopes()
            ->where('status', 'active')
            ->count();

        return view('admin.plans.edit', [
            'plan' => $plan,
            'activeShopsCount' => $activeShopsCount,
        ]);
    }

    public function update(UpdatePlanRequest $request, Plan $plan): RedirectResponse
    {
        $validated = $request->validated();

        $isActive = $plan->slug === 'free' ? true : $request->boolean('is_active');

        $plan->update([
            'name' => $validated['name'],
            'price_bdt' => $validated['price_bdt'],
            'order_limit' => $validated['order_limit'],
            'product_limit' => $validated['product_limit'],
            'user_limit' => $validated['user_limit'],
            'features' => [
                'courier' => $request->boolean('feature_courier'),
                'reports' => $request->boolean('feature_reports'),
                'storefront' => $request->boolean('feature_storefront'),
            ],
            'is_active' => $isActive,
        ]);

        return redirect()
            ->route('admin.plans.index')
            ->with('toast', __("Plan {$plan->name} updated."));
    }

    public function toggle(Plan $plan): RedirectResponse
    {
        if ($plan->slug === 'free') {
            return redirect()
                ->route('admin.plans.index')
                ->with('toast', __('The Free plan must remain active as the fallback plan.'));
        }

        $plan->update(['is_active' => ! $plan->is_active]);

        $state = $plan->is_active ? 'activated' : 'deactivated';

        return redirect()
            ->route('admin.plans.index')
            ->with('toast', __("Plan {$plan->name} {$state}."));
    }
}
