<?php

namespace App\Http\Resources;

use App\Models\PresensiKelas;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A recorded class attendance, for the kasir's list.
 *
 * @mixin PresensiKelas
 */
class PresensiKelasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $booking = $this->booking;
        $session = $booking->jadwalHarian;

        return [
            'id_presensi_kelas' => $this->id_presensi_kelas,
            'no_struk'          => $this->no_struk,
            'tanggal'           => (string) $this->tanggal,
            'jenis'             => $booking->jenis,
            'status'            => $booking->status,
            'hari'              => $session->hari->toDateString(),
            'nama_kelas'        => $session->kelas->nama_kelas,
            'nama_instruktur'   => $session->teacher()?->nama_instruktur,
            'nama_member'       => $booking->member->nama_member,
        ];
    }
}
