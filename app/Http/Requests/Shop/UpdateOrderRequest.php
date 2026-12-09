<?php

namespace App\Http\Requests\Shop;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Rules\BangladeshiPhone;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        return ($this->user()?->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Staff) ?? false)
            && $order !== null
            && $order->status === OrderStatus::Pending;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('customer_phone')) {
            $merge['customer_phone'] = Phone::normalize((string) $this->input('customer_phone'));
        }

        foreach (['delivery_charge', 'discount', 'advance_paid'] as $numericField) {
            if ($this->input($numericField) === null || $this->input($numericField) === '') {
                $merge[$numericField] = 0;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        $tenantId = $this->user()->tenant_id;

        return [
            'customer_phone' => ['required', 'string', 'max:20', new BangladeshiPhone()],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_address' => ['required', 'string', 'min:10', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where('tenant_id', $tenantId)
                    ->whereNull('deleted_at'),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'delivery_charge' => ['required', 'numeric', 'min:0'],
            'discount' => ['required', 'numeric', 'min:0'],
            'advance_paid' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
