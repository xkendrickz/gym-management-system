<?php

namespace App\Http\Resources;

use App\Enums\ClassBookingStatus;
use App\Models\DepositKelas;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A class package receipt (FR-DEP-02).
 *
 * @mixin DepositKelas
 */
class DepositKelasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_deposit_paket'     => $this->id_deposit_paket,
            'no_struk'             => $this->no_struk,
            'tanggal'              => (string) $this->tanggal,
            /** Sessions paid for */
            'deposit'              => $this->deposit,
            'harga'                => $this->harga,
            /** Sessions given, bonus included: those left plus those booked since, so a reprint shows what was sold */
            'jumlah_deposit_paket' => $this->jumlah_deposit_paket + $this->bookings()->whereIn('status', ClassBookingStatus::holdingPlace())->count(),
            'berlaku_sampai'       => $this->berlaku_sampai?->toDateString(),
            'id_kelas'             => $this->id_kelas,
            'nama_kelas'           => $this->kelas->nama_kelas,
            'id_member'            => $this->id_member,
            'member_id'            => $this->member->member_id,
            'nama_member'          => $this->member->nama_member,
            'id_pegawai'           => $this->id_pegawai,
            'nama_pegawai'         => $this->pegawai?->nama_pegawai,
            /** When the MO approved voiding it, null while it stands */
            'dibatalkan_pada' => $this->dibatalkan_pada?->toDateTimeString(),
        ];
    }
}
