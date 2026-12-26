<?php

namespace App\Rules;

use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A birth date at least so many years ago. Put it after `date`, with bail.
 */
class MinimumAge implements ValidationRule
{
    public function __construct(private int $years) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (Carbon::parse($value)->gt(Carbon::today()->subYears($this->years))) {
            $fail("Umur minimal {$this->years} tahun. Periksa tanggal lahirnya.");
        }
    }
}
