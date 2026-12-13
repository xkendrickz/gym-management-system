<?php

namespace App\Http\Resources;

use App\Models\BookingKelas;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A member's class booking with its session. Load jadwalHarian with details.
 *
 * @mixin BookingKelas
 */
class BookingKelasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $session = $this->jadwalHarian;

        return [
            'id_booking_kelas' => $this->id_booking_kelas,
            'no_booking'       => $this->no_booking,
            /** paket or reguler */
            'jenis'            => $this->jenis,
            /** What it cost from the regular balance (0 for a package) */
            'harga'            => $this->harga,
            /** 0 booked, 1 attended, 2 cancelled, 3 refunded because the class was Libur */
            'status'           => $this->status,
            'id_jadwal_harian' => $this->id_jadwal_harian,
            'hari'             => $session->hari->toDateString(),
            'jam'              => $session->jam,
            'nama_kelas'       => $session->kelas->nama_kelas,
            'nama_instruktur'  => $session->teacher()?->nama_instruktur,
        ];
    }
}
