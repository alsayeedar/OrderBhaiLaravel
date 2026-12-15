<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\UpdateCourierSettingsRequest;
use App\Http\Requests\Shop\UpdateSettingsRequest;
use App\Http\Requests\Shop\UpdateShopSlugRequest;
use App\Http\Requests\Shop\UpdateStorefrontSettingsRequest;
use App\Models\CourierSetting;
use App\Models\Tenant;
use App\Services\Courier\CourierManager;
use App\Services\PlanLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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
            'savedCourierFields' => $tenant->courierSettings()->whereIn('courier', ['pathao', 'redx'])->get()
                ->mapWithKeys(fn (CourierSetting $setting) => [$setting->courier => array_keys($setting->profile ?? [])]),
            'maskedApiKey' => $steadfast?->maskedApiKey(),
            'maskedSecretKey' => $steadfast?->maskedSecretKey(),
            'canUseStorefront' => $this->planLimiter->hasFeature($tenant, 'storefront'),
            'canChangeSlug' => $tenant->canChangeSlug(),
            'nextSlugChangeDate' => $tenant->nextSlugChangeAt()?->timezone('Asia/Dhaka')->format('d M Y'),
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
            if ($steadfast->is_active && config('orderbhai.steadfast_enabled')
                && (blank($steadfast->api_key) || blank($steadfast->secret_key))) {
                throw ValidationException::withMessages([
                    'default_courier' => 'Enter both Steadfast keys before enabling live booking.',
                ]);
            }
            $steadfast->save();

            foreach (['pathao' => ['client_id', 'client_secret', 'username', 'password', 'store_id'], 'redx' => ['token']] as $name => $required) {
                $fields = array_filter($validated[$name] ?? [], fn ($value) => filled($value));
                $active = $validated['default_courier'] === $name;
                $setting = $tenant->courierSettings()->firstOrNew(['courier' => $name]);

                if (! $active && ! $fields) {
                    if ($setting->exists && $setting->is_active) {
                        $setting->is_active = false;
                        $setting->save();
                    }

                    continue;
                }

                $profile = array_replace($setting->profile ?? [], $fields);
                if ($active && array_diff($required, array_keys($profile))) {
                    throw ValidationException::withMessages([
                        'default_courier' => __('Complete the required merchant fields before selecting this courier.'),
                    ]);
                }
                if ($active && ! config('orderbhai.'.$name.'_enabled')) {
                    throw ValidationException::withMessages([
                        'default_courier' => __('Live booking is disabled. Save credentials with your current courier selected.'),
                    ]);
                }
                $setting->profile = $profile;
                $setting->is_active = $active;
                $setting->save();
            }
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

    public function checkSlugAvailability(Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;
        $evaluation = Tenant::evaluateSlug($tenant, (string) $request->query('slug', ''));

        return response()->json([
            'normalized' => $evaluation['normalized'],
            'available' => $evaluation['available'],
            'can_change' => $tenant->canChangeSlug(),
            'message' => $evaluation['message'],
        ]);
    }

    public function updateSlug(UpdateShopSlugRequest $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        $newSlug = $request->validated()['slug'];

        DB::transaction(function () use ($tenant, $newSlug) {
            $lockedTenant = Tenant::query()->whereKey($tenant->id)->lockForUpdate()->firstOrFail();

            if (! $lockedTenant->canChangeSlug()) {
                $nextDate = $lockedTenant->nextSlugChangeAt()?->timezone('Asia/Dhaka')->format('d M Y');
                throw ValidationException::withMessages([
                    'slug' => __('You can change your store link once per month. Next change available on :date.', ['date' => $nextDate]),
                ]);
            }

            $evaluation = Tenant::evaluateSlug($lockedTenant, $newSlug);
            if (! $evaluation['available']) {
                throw ValidationException::withMessages([
                    'slug' => $evaluation['message'],
                ]);
            }

            $lockedTenant->update([
                'slug' => $evaluation['normalized'],
                'slug_changed_at' => now(),
            ]);
        });

        return redirect()
            ->route('settings.edit')
            ->with('active_tab', 'slug')
            ->with('toast', __('Store link updated to /shop/:slug.', ['slug' => $newSlug]));
    }
}
