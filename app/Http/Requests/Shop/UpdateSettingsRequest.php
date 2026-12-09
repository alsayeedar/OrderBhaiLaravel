<?php

namespace App\Http\Requests\Shop;

use App\Rules\BangladeshiPhone;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('owner_phone')) {
            $raw = trim((string) $this->input('owner_phone'));
            $this->merge([
                'owner_phone' => $raw === '' ? null : Phone::normalize($raw),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'shop_name' => ['required', 'string', 'max:120'],
            'owner_phone' => ['nullable', 'string', 'max:20', new BangladeshiPhone()],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }
}
