<?php

namespace App\Enums;

/**
 * pembatalan.jenis, and the kind of a row in the kasir's transaction list.
 * AppServiceProvider maps each value to its model.
 */
enum TransactionType: string
{
    case Aktivasi = 'aktivasi';
    case DepositReguler = 'depositReguler';
    case DepositKelas = 'depositKelas';
}
