<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nomor HP Indonesia: diawali 08, 628, atau +628, total 10–15 digit.
 */
class NomorHp implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^(\+62|62|0)8\d{7,12}$/', $value)) {
            $fail('Format :attribute tidak valid. Contoh: 081234567890.');
        }
    }
}
