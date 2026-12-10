<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_super_admin;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('order_limit') === '' || $this->input('order_limit') === null) {
            $this->merge(['order_limit' => null]);
        }
        if ($this->input('product_limit') === '' || $this->input('product_limit') === null) {
            $this->merge(['product_limit' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'slug' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('plans', 'slug')],
            'price_bdt' => ['required', 'numeric', 'min:0'],
            'order_limit' => ['nullable', 'integer', 'min:1'],
            'product_limit' => ['nullable', 'integer', 'min:1'],
            'user_limit' => ['required', 'integer', 'min:1', 'max:1000'],
            'feature_courier' => ['sometimes', 'boolean'],
            'feature_reports' => ['sometimes', 'boolean'],
            'feature_storefront' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
