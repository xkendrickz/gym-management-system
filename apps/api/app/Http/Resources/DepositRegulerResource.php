<?php

namespace App\Http\Resources;

use App\Models\DepositReguler;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A regular top-up receipt (FR-DEP-01).
 *
 * @mixin DepositReguler
 */
class DepositRegulerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_deposit_reguler'    => $this->id_deposit_reguler,
            'no_struk'              => $this->no_struk,
            'tanggal'               => (string) $this->tanggal,
            'deposit'               => $this->deposit,
            'bonus'                 => $this->bonus,
            /** Balance before this top-up */
            'sisa_deposit_sebelum'  => $this->total_deposit_reguler - $this->deposit - $this->bonus,
            /** Balance after it */
            'total_deposit_reguler' => $this->total_deposit_reguler,
            'id_member'             => $this->id_member,
            'member_id'             => $this->member->member_id,
            'nama_member'           => $this->member->nama_member,
            'id_pegawai'            => $this->id_pegawai,
            'nama_pegawai'          => $this->pegawai?->nama_pegawai,
            /** When the MO approved voiding it, null while it stands */
            'dibatalkan_pada' => $this->dibatalkan_pada?->toDateTimeString(),
        ];
    }
}
