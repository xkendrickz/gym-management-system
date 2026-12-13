<?php

namespace App\Http\Resources;

use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Pegawai
 */
class PegawaiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_pegawai'    => $this->id_pegawai,
            /** 1 admin, 2 MO, 3 kasir */
            'id_role'       => $this->id_role,
            'nama_pegawai'  => $this->nama_pegawai,
            'tanggal_lahir' => $this->tanggal_lahir?->toDateString(),
            'username'      => $this->username,
        ];
    }
}
