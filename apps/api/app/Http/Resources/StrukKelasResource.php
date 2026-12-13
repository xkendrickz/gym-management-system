<?php

namespace App\Http\Resources;

use App\Models\PresensiKelas;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A class attendance receipt, from the values stored when attendance was
 * marked (FR-ATT-03, NFR-DAT-02).
 *
 * @mixin PresensiKelas
 */
class StrukKelasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $booking = $this->booking;
        $session = $booking->jadwalHarian;

        return [
            'no_struk'             => $this->no_struk,
            /** d/m/Y H:i */
            'tanggal'              => Carbon::parse($this->tanggal)->format('d/m/Y H:i'),
            /** paket or reguler */
            'jenis'                => $booking->jenis,
            'member_id'            => $booking->member->member_id,
            'nama_member'          => $booking->member->nama_member,
            'nama_kelas'           => $session->kelas->nama_kelas,
            'nama_instruktur'      => $session->teacher()?->nama_instruktur,
            'tarif'                => $this->harga,
            'sisa_deposit_reguler' => $this->sisa_deposit_reguler,
            'sisa_deposit_paket'   => $this->sisa_paket,
            'berlaku_sampai'       => $this->berlaku_sampai?->toDateString(),
        ];
    }
}
