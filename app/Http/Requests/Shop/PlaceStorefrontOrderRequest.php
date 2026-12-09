<?php

namespace App\Http\Requests\Shop;

use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PlaceStorefrontOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('customer_phone')) {
            $this->merge([
                'customer_phone' => Phone::normalize((string) $this->input('customer_phone')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'customer_phone' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/'],
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_address' => ['required', 'string', 'min:5', 'max:500'],
            'delivery_zone' => ['required', 'string', 'in:inside_dhaka,outside_dhaka'],
            'notes' => ['nullable', 'string', 'max:300'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'min:1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'captcha_answer' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_phone.regex' => 'Enter a valid 11-digit Bangladeshi mobile number starting with 01.',
            'items.required' => 'Add at least one product to your order.',
            'items.min' => 'Add at least one product to your order.',
            'captcha_answer.required' => 'Please solve the math question before placing your order.',
            'captcha_answer.integer' => 'Enter a valid number for the math question.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $tenant = $this->route('tenant');
                if (! $tenant || $validator->errors()->has('captcha_answer')) {
                    return;
                }

                $sessionKey = "storefront_captcha.{$tenant->id}";
                $expected = $this->session()->get("{$sessionKey}.answer");
                $submitted = $this->input('captcha_answer');

                if ($expected === null || (int) $submitted !== (int) $expected) {
                    $this->session()->forget($sessionKey);
                    $validator->errors()->add('captcha_answer', 'Incorrect math answer. Please try the new question.');
                }
            },
        ];
    }
}
