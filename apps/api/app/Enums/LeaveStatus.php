<?php

namespace App\Enums;

/**
 * izin.konfirmasi
 */
enum LeaveStatus: int
{
    case Pending = 0;
    case Approved = 1;
    case Rejected = 2;
}
