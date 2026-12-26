<?php

namespace App\Http\Resources;

use App\Models\Aktivasi;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An activation receipt (FR-MEM-04).
 *
 * @mixin Aktivasi
 */
class AktivasiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_aktivasi'      => $this->id_aktivasi,
            'no_struk'         => $this->no_struk,
            'tanggal_aktivasi' => (string) $this->tanggal_aktivasi,
            'harga'            => $this->harga,
            'masa_aktif'       => $this->masa_aktif?->toDateString(),
            'id_member'        => $this->id_member,
            'member_id'        => $this->member->member_id,
            'nama_member'      => $this->member->nama_member,
            'id_pegawai'       => $this->id_pegawai,
            'nama_pegawai'     => $this->pegawai?->nama_pegawai,
            /** When the MO approved voiding it, null while it stands */
            'dibatalkan_pada' => $this->dibatalkan_pada?->toDateTimeString(),
        ];
    }
}
