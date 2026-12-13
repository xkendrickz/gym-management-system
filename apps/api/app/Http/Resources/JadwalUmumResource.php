<?php

namespace App\Http\Resources;

use App\Models\JadwalUmum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin JadwalUmum
 */
class JadwalUmumResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_jadwal_umum'  => $this->id_jadwal_umum,
            /** monday to sunday */
            'hari'            => $this->hari,
            'jam'             => $this->jam,
            'id_kelas'        => $this->id_kelas,
            'nama_kelas'      => $this->kelas->nama_kelas,
            'tarif'           => $this->kelas->tarif,
            'id_instruktur'   => $this->id_instruktur,
            'nama_instruktur' => $this->instruktur->nama_instruktur,
        ];
    }
}
