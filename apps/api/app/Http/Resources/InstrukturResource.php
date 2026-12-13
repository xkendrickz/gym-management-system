<?php

namespace App\Http\Resources;

use App\Models\Instruktur;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Instruktur
 */
class InstrukturResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_instruktur'   => $this->id_instruktur,
            'nama_instruktur' => $this->nama_instruktur,
            'tanggal_lahir'   => $this->tanggal_lahir?->toDateString(),
            'username'        => $this->username,
        ];
    }
}
