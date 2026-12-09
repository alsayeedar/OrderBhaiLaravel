<?php

namespace App\Http\Requests\Shop;

use App\Enums\UserRole;
use App\Rules\BangladeshiPhone;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Owner, UserRole::Manager, UserRole::Staff) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge([
                'phone' => Phone::normalize((string) $this->input('phone')),
            ]);
        }
    }

    public function rules(): array
    {
        $tenantId = $this->user()->tenant_id;
        $customer = $this->route('customer');

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                'required',
                'string',
                'max:20',
                new BangladeshiPhone(),
                Rule::unique('customers', 'phone')
                    ->where('tenant_id', $tenantId)
                    ->ignore($customer?->id),
            ],
            'address' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }
}
