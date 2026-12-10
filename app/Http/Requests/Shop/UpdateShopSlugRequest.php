<?php

namespace App\Http\Requests\Shop;

use App\Enums\UserRole;
use App\Models\Tenant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class UpdateShopSlugRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->hasRole(UserRole::Owner) ?? false) && $this->user()?->tenant !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('slug')) {
            $this->merge([
                'slug' => Str::lower(trim((string) $this->input('slug'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'min:3', 'max:60'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $tenant = $this->user()?->tenant;
                if (! $tenant || $validator->errors()->has('slug')) {
                    return;
                }

                if (! $tenant->canChangeSlug()) {
                    $nextDate = $tenant->nextSlugChangeAt()?->timezone('Asia/Dhaka')->format('d M Y');
                    $validator->errors()->add('slug', __('You can change your store link once per month. Next change available on :date.', ['date' => $nextDate]));

                    return;
                }

                $evaluation = Tenant::evaluateSlug($tenant, (string) $this->input('slug'));
                if (! $evaluation['available']) {
                    $validator->errors()->add('slug', $evaluation['message']);
                }
            },
        ];
    }
}
