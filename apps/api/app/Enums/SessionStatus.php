<?php

namespace App\Enums;

/**
 * jadwal_harian.status
 */
enum SessionStatus: int
{
    case Normal = 0;
    case Libur = 1;
    // Taught by id_instruktur_pengganti
    case Digantikan = 2;

    public function label(): ?string
    {
        return match ($this) {
            self::Normal     => null,
            self::Libur      => 'Libur',
            self::Digantikan => 'Digantikan',
        };
    }
}
