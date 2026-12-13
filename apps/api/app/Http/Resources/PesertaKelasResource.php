<?php

namespace App\Http\Resources;

use App\Models\BookingKelas;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A participant of an instructor's session today.
 *
 * @mixin BookingKelas
 */
class PesertaKelasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $session = $this->jadwalHarian;

        return [
            'id_booking_kelas' => $this->id_booking_kelas,
            'id_jadwal_harian' => $this->id_jadwal_harian,
            'jam'              => $session->jam,
            'nama_kelas'       => $session->kelas->nama_kelas,
            'nama_instruktur'  => $session->teacher()?->nama_instruktur,
            'nama_member'      => $this->member->nama_member,
            'jenis'            => $this->jenis,
            /** 0 booked, 1 present */
            'status'           => $this->status,
        ];
    }
}
