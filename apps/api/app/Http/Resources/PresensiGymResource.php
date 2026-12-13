<?php

namespace App\Http\Resources;

use App\Models\BookingGym;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A gym booking of the day with its check-in, for the kasir.
 *
 * @mixin BookingGym
 */
class PresensiGymResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_booking_gym'  => $this->id_booking_gym,
            'member_id'       => $this->member->member_id,
            'nama_member'     => $this->member->nama_member,
            'tanggal'         => $this->tanggal->toDateString(),
            'slot_waktu'      => $this->slot_waktu,
            /** 0 booked, 1 checked in */
            'status'          => $this->status,
            'id_presensi_gym' => $this->presensi?->id_presensi_gym,
            'no_struk'        => $this->presensi?->no_struk,
        ];
    }
}
