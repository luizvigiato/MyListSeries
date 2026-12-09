<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Phone in E.164 (PLANEJAMENTO §10.8). Run normalize() on the input first;
 * the database always keeps "+" followed by digits only.
 */
class Phone implements ValidationRule
{
    /** "+55 (11) 99999-9999" → "+5511999999999"; empty or just the "+55" prefix → null. */
    public static function normalize(?string $input): ?string
    {
        $phone = preg_replace('/[\s().-]/', '', (string) $input);

        return in_array($phone, ['', '+', '+55'], true) ? null : $phone;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $valid = is_string($value)
            && preg_match('/^\+[1-9]\d{7,14}$/', $value)
            // Brazil: 2-digit area code (no leading 0) + 8 (landline) or 9 (mobile) digits.
            && (! str_starts_with($value, '+55') || preg_match('/^\+55[1-9]\d{9,10}$/', $value));

        if (! $valid) {
            $fail('validation.phone')->translate();
        }
    }
}
