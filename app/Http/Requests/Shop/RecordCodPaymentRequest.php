<?php

namespace App\Http\Requests\Shop;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class RecordCodPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Owner, UserRole::Manager) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('courier_fee') === null || $this->input('courier_fee') === '') {
            $this->merge(['courier_fee' => 0]);
        }
    }

    public function rules(): array
    {
        return [
            'received_amount' => ['required', 'numeric', 'min:0'],
            'courier_fee' => ['required', 'numeric', 'min:0'],
            'settled_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
