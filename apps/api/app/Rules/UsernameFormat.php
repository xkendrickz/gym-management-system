<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Letters, digits and . _ - @ +, so a username is easy to type at sign-in.
 * An account keeps an older username as long as it is not changed.
 */
class UsernameFormat implements ValidationRule
{
    public function __construct(private ?string $current = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value !== $this->current && !preg_match('/^[A-Za-z0-9._@+-]+$/D', (string) $value)) {
            $fail('Username hanya boleh berisi huruf, angka, titik, strip, garis bawah, @ dan +.');
        }
    }
}
