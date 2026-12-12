<?php

namespace App\Support;

/**
 * Money as the interface shows it, e.g. "Rp 3.000.000" (NFR-USE-01).
 */
final class Rupiah
{
    public static function format(float|int|string|null $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
}
