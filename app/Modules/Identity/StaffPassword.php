<?php

namespace App\Modules\Identity;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class StaffPassword implements ValidationRule
{
    private const COMMON = [
        '1234567890', '0123456789', '0987654321', '1111111111',
        '1234512345', '12345678910', 'qwertyuiop', 'qwerty12345',
        'qwerty123456', 'password123', 'password1234', 'password12345',
        'password123!', 'administrator', 'admin12345', 'admin123456',
        'welcome123', 'welcome1234', 'letmein123', 'iloveyou123',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || strlen($value) > 72 || str_contains($value, "\0")) {
            $fail('Use a password of 10 or more characters that fits within 72 bytes.');

            return;
        }

        if (in_array(Str::lower($value), self::COMMON, true)) {
            $fail('This password is commonly used. Choose a different password.');
        }
    }
}
