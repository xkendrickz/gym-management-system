<?php

namespace App\Enums;

/**
 * booking_kelas.jenis: how a class booking was paid
 */
enum PaymentType: string
{
    // One session from a class package
    case Paket = 'paket';
    // The class tarif from the regular balance
    case Reguler = 'reguler';
}
