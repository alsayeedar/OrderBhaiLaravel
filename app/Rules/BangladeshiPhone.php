<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class BangladeshiPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_numeric($value)) {
            $fail('Enter a phone number like 01712345678.');

            return;
        }

        if (! Phone::isValid((string) $value)) {
            $fail('Enter a phone number like 01712345678.');
        }
    }
}
