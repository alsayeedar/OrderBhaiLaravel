<?php

namespace App\Http\Requests\Shop;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourierSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Owner) ?? false;
    }

    public function rules(): array
    {
        return [
            'default_courier' => ['required', 'string', Rule::in(['mock', 'steadfast', 'pathao', 'redx'])],
            'pathao' => ['sometimes', 'array:client_id,client_secret,username,password,store_id'],
            'pathao.client_id' => ['nullable', 'string', 'max:255'],
            'pathao.client_secret' => ['nullable', 'string', 'max:512'],
            'pathao.username' => ['nullable', 'string', 'max:255'],
            'pathao.password' => ['nullable', 'string', 'max:512'],
            'pathao.store_id' => ['nullable', 'integer', 'min:1'],
            'redx' => ['sometimes', 'array:token,store_id'],
            'redx.token' => ['nullable', 'string', 'max:4096'],
            'redx.store_id' => ['nullable', 'integer', 'min:1'],
            'steadfast_api_key' => ['nullable', 'string', 'max:255'],
            'steadfast_secret_key' => ['nullable', 'string', 'max:255'],
        ];
    }
}
