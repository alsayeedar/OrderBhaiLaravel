<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\UpdateCourierSettingsRequest;
use App\Http\Requests\Shop\UpdateSettingsRequest;
use App\Http\Requests\Shop\UpdateStorefrontSettingsRequest;
use App\Models\CourierSetting;
use App\Services\Courier\CourierManager;
use App\Services\PlanLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly CourierManager $courierManager,
        private readonly PlanLimiter $planLimiter,
    ) {}

    public function edit(Request $request): View
    {
        $tenant = $request->user()->tenant;
        $steadfast = CourierSetting::query()->where('courier', 'steadfast')->first();

        return view('settings.edit', [
            'tenant' => $tenant,
            'defaultCourier' => $this->courierManager->defaultCourierFor($tenant),
            'maskedApiKey' => $steadfast?->maskedApiKey(),
            'maskedSecretKey' => $steadfast?->maskedSecretKey(),
            'canUseStorefront' => $this->planLimiter->hasFeature($tenant, 'storefront'),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        $tenant->update($request->validated());

        return redirect()
            ->route('settings.edit')
            ->with('toast', __('Shop settings updated.'));
    }

    public function updateCouriers(UpdateCourierSettingsRequest $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        $validated = $request->validated();

        DB::transaction(function () use ($tenant, $validated) {
            CourierSetting::query()
                ->where('tenant_id', $tenant->id)
                ->update(['is_active' => false]);

            CourierSetting::query()->updateOrCreate(
                ['tenant_id' => $tenant->id, 'courier' => 'mock'],
                ['is_active' => $validated['default_courier'] === 'mock']
            );

            $steadfast = CourierSetting::query()->firstOrNew([
                'tenant_id' => $tenant->id,
                'courier' => 'steadfast',
            ]);

            if (! empty($validated['steadfast_api_key'])) {
                $steadfast->api_key = $validated['steadfast_api_key'];
            }
            if (! empty($validated['steadfast_secret_key'])) {
                $steadfast->secret_key = $validated['steadfast_secret_key'];
            }
            $steadfast->is_active = $validated['default_courier'] === 'steadfast';
            $steadfast->save();
        });

        return redirect()
            ->route('settings.edit')
            ->with('active_tab', 'couriers')
            ->with('toast', __('Courier settings updated.'));
    }

    public function updateStorefront(UpdateStorefrontSettingsRequest $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        $validated = $request->validated();

        $tenant->update([
            'storefront_enabled' => $request->boolean('storefront_enabled'),
            'storefront_tagline' => $validated['storefront_tagline'] ?? null,
            'storefront_delivery_inside_dhaka' => $validated['storefront_delivery_inside_dhaka'],
            'storefront_delivery_outside_dhaka' => $validated['storefront_delivery_outside_dhaka'],
        ]);

        return redirect()
            ->route('settings.edit')
            ->with('active_tab', 'storefront')
            ->with('toast', __('Storefront settings updated.'));
    }
}
