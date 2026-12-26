<?php

namespace App\Http\Resources;

use App\Models\Izin;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A leave request with its session. Load instruktur, jadwalHarian.kelas and decidedBy.
 *
 * @mixin Izin
 */
class IzinResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_izin'          => $this->id_izin,
            'id_instruktur'    => $this->id_instruktur,
            'nama_instruktur'  => $this->whenLoaded('instruktur', fn () => $this->instruktur->nama_instruktur),
            'id_jadwal_harian' => $this->id_jadwal_harian,
            'nama_kelas'       => $this->whenLoaded('jadwalHarian', fn () => $this->jadwalHarian->kelas->nama_kelas),
            'jam'              => $this->whenLoaded('jadwalHarian', fn () => $this->jadwalHarian->jam),
            /** Members booked on the session, refunded when it becomes Libur */
            'jumlah_booking'   => $this->whenLoaded('jadwalHarian', fn () => (int) $this->jadwalHarian->jumlah_booking),
            'detail_izin'      => $this->detail_izin,
            /** The session date */
            'tanggal_izin'     => $this->tanggal_izin,
            /** 0 pending, 1 approved, 2 rejected */
            'konfirmasi'       => $this->konfirmasi,
            'decided_by'       => $this->decided_by,
            'decided_at'       => $this->decided_at,
            'diputuskan_oleh'  => $this->whenLoaded('decidedBy', fn () => $this->decidedBy?->nama_pegawai),
            'created_at'       => $this->created_at?->toDateTimeString(),
        ];
    }
}
