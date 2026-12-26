<?php

namespace App\Http\Resources;

use App\Models\BookingGym;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin BookingGym
 */
class BookingGymResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_booking_gym' => $this->id_booking_gym,
            'id_member'      => $this->id_member,
            'tanggal'        => $this->tanggal->toDateString(),
            /** H:i:s */
            'slot_waktu'     => $this->slot_waktu,
            /** 0 booked, 1 attended, 2 cancelled */
            'status'         => $this->status,
            /** Whether the kasir booked it for the member */
            'oleh_kasir'     => $this->id_pegawai !== null,
        ];
    }
}
