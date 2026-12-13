<?php

namespace App\Http\Resources;

use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Kelas
 */
class KelasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_kelas'   => $this->id_kelas,
            'nama_kelas' => $this->nama_kelas,
            /** Rupiah per session */
            'tarif'      => $this->tarif,
        ];
    }
}
