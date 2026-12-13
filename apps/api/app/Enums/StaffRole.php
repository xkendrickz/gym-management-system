<?php

namespace App\Enums;

/**
 * pegawai.id_role
 */
enum StaffRole: int
{
    case Admin = 1;
    case Mo = 2;
    case Kasir = 3;

    /**
     * The role name used by the role: middleware and the web app.
     */
    public function key(): string
    {
        return strtolower($this->name);
    }
}
