<?php

namespace App\Http\Resources;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Member
 */
class MemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_member'            => $this->id_member,
            /** The printed member number, e.g. 26.12.7 */
            'member_id'            => $this->member_id,
            'nama_member'          => $this->nama_member,
            'alamat'               => $this->alamat,
            'tanggal_lahir'        => $this->tanggal_lahir?->toDateString(),
            'tanggal_daftar'       => $this->tanggal_daftar?->toDateString(),
            'telepon'              => $this->telepon,
            'email'                => $this->email,
            'username'             => $this->username,
            /** 1 active, 0 not activated or expired */
            'status'               => $this->status,
            'sisa_deposit_reguler' => $this->sisa_deposit_reguler,
            /** Active through this date */
            'masa_aktif'           => $this->masa_aktif?->toDateString(),
            /** Usable class packages, on a single member */
            'paket'                => PaketResource::collection($this->whenLoaded('pakets')),
        ];
    }
}
