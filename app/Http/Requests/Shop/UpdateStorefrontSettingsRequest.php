<?php

namespace App\Http\Requests\Shop;

use App\Enums\UserRole;
use App\Services\PlanLimiter;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStorefrontSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user || ! $user->hasRole(UserRole::Owner) || ! $user->tenant) {
            return false;
        }

        return app(PlanLimiter::class)->hasFeature($user->tenant, 'storefront');
    }

    public function rules(): array
    {
        return [
            'storefront_enabled' => ['sometimes', 'boolean'],
            'storefront_tagline' => ['nullable', 'string', 'max:160'],
            'storefront_delivery_inside_dhaka' => ['required', 'numeric', 'min:0', 'max:99999'],
            'storefront_delivery_outside_dhaka' => ['required', 'numeric', 'min:0', 'max:99999'],
        ];
    }
}
