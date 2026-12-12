<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * A member's email is unique whatever its letter case, so "A@x.id" cannot sit
 * next to "a@x.id". Deactivated members keep theirs.
 */
class EmailAvailable implements ValidationRule
{
    public function __construct(private $ignoreId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $taken = DB::table('member')
            ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim((string) $value))])
            ->when($this->ignoreId !== null, fn ($q) => $q->where('id_member', '!=', $this->ignoreId))
            ->exists();

        if ($taken) {
            $fail('Email sudah digunakan.');
        }
    }
}
