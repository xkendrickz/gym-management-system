<?php

namespace App\Http\Resources;

use App\Enums\SessionStatus;
use App\Models\JadwalHarian;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A session with its class, the instructor who teaches it and its status.
 * Load it with withDetails() and the approved leave (see JadwalHarianController).
 *
 * @mixin JadwalHarian
 */
class JadwalHarianResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $keterangan = $this->relationLoaded('izin') ? $this->izin->first()?->detail_izin : null;

        return [
            'id_jadwal_harian'          => $this->id_jadwal_harian,
            'hari'                      => $this->hari->toDateString(),
            'jam'                       => $this->jam,
            'id_kelas'                  => $this->id_kelas,
            'nama_kelas'                => $this->kelas->nama_kelas,
            'tarif'                     => $this->kelas->tarif,
            'id_instruktur'             => $this->id_instruktur,
            /** Who teaches: the substitute when Digantikan */
            'nama_instruktur'           => $this->teacher()?->nama_instruktur,
            /** Who is scheduled */
            'nama_instruktur_jadwal'    => $this->instruktur?->nama_instruktur,
            'id_instruktur_pengganti'   => $this->id_instruktur_pengganti,
            'nama_instruktur_pengganti' => $this->pengganti?->nama_instruktur,
            /** 0 normal, 1 Libur, 2 Digantikan */
            'status_jadwal'             => $this->status,
            'label_status'              => $this->status->label(),
            /** The approved leave reason, if any */
            'keterangan'                => $keterangan,
            /** For older app versions: the leave reason (or "Libur") when Libur, else null */
            'status'                    => $this->status === SessionStatus::Libur ? ($keterangan ?: 'Libur') : null,
        ];
    }
}
