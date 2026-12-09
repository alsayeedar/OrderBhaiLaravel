<?php

namespace App\Http\Requests\Shop;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    public function rules(): array
    {
        $assignable = array_map(fn (UserRole $r) => $r->value, UserRole::assignable());

        return [
            'role' => ['required', Rule::in($assignable)],
        ];
    }
}
