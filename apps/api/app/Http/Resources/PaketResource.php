<?php

namespace App\Http\Resources;

use App\Models\DepositKelas;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A usable class package of a member.
 *
 * @mixin DepositKelas
 */
class PaketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_deposit_paket'     => $this->id_deposit_paket,
            'id_kelas'             => $this->id_kelas,
            'nama_kelas'           => $this->kelas->nama_kelas,
            /** Sessions left */
            'jumlah_deposit_paket' => $this->jumlah_deposit_paket,
            'berlaku_sampai'       => $this->berlaku_sampai?->toDateString(),
        ];
    }
}
