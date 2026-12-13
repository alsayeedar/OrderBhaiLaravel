<?php

namespace App\Http\Requests\Admin;

use App\Models\PaymentSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePaymentSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_super_admin;
    }

    public function rules(): array
    {
        return [
            'bkash_active' => ['sometimes', 'boolean'],
            'bkash_sandbox' => ['sometimes', 'boolean'],
            'bkash_app_key' => ['nullable', 'string', 'max:500'],
            'bkash_app_secret' => ['nullable', 'string', 'max:500'],
            'bkash_username' => ['nullable', 'string', 'max:255'],
            'bkash_password' => ['nullable', 'string', 'max:500'],
            'bkash_callback_url' => ['nullable', 'url', 'max:255'],

            'stripe_active' => ['sometimes', 'boolean'],
            'stripe_sandbox' => ['sometimes', 'boolean'],
            'stripe_public_key' => ['nullable', 'string', 'max:500'],
            'stripe_secret_key' => ['nullable', 'string', 'max:500'],
            'stripe_webhook_secret' => ['nullable', 'string', 'max:500'],

            'mock_active' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $existing = PaymentSetting::query()->get()->keyBy('gateway');

                if ($this->boolean('bkash_active')) {
                    $bkash = $existing->get('bkash');
                    $hasKey = filled($this->input('bkash_app_key')) || filled($bkash?->public_key);
                    $hasSecret = filled($this->input('bkash_app_secret')) || filled($bkash?->secret_key);
                    $hasUser = filled($this->input('bkash_username')) || filled($bkash?->username);
                    $hasPass = filled($this->input('bkash_password')) || filled($bkash?->password);

                    if (! ($hasKey && $hasSecret && $hasUser && $hasPass)) {
                        $validator->errors()->add('bkash_active', __('Provide all bKash credentials (App Key, App Secret, Username, and Password) before enabling bKash.'));
                    }
                }

                if ($this->boolean('stripe_active')) {
                    $stripe = $existing->get('stripe');
                    $hasSecret = filled($this->input('stripe_secret_key')) || filled($stripe?->secret_key);

                    if (! $hasSecret) {
                        $validator->errors()->add('stripe_active', __('Provide a Stripe Secret Key before enabling Stripe.'));
                    }
                }
            },
        ];
    }
}
