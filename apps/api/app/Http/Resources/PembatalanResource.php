<?php

namespace App\Http\Resources;

use App\Models\Aktivasi;
use App\Models\DepositKelas;
use App\Models\DepositReguler;
use App\Models\Pembatalan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A request to void a transaction. Load transaksi with its member and
 * pegawai, requestedBy and decidedBy.
 *
 * @mixin Pembatalan
 */
class PembatalanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $transaksi = $this->transaksi;
        $member = $transaksi->member;

        return [
            'id_pembatalan'        => $this->id_pembatalan,
            'jenis'                => $this->jenis,
            /** The id of the activation, top-up or package, for its receipt */
            'id_transaksi'         => $this->id_transaksi,
            'no_struk'             => (string) $transaksi->no_struk,
            /** The day of the transaction */
            'tanggal'              => substr((string) ($transaksi instanceof Aktivasi ? $transaksi->tanggal_aktivasi : $transaksi->tanggal), 0, 10),
            /** The class of a package */
            'nama_kelas'           => $transaksi instanceof DepositKelas ? $transaksi->kelas->nama_kelas : null,
            /** What the member paid, without bonus */
            'nominal'              => (float) ($transaksi instanceof DepositReguler ? $transaksi->deposit : $transaksi->harga),
            /** The bonus of a top-up, taken back with it */
            'bonus'                => (float) ($transaksi instanceof DepositReguler ? $transaksi->bonus : 0),
            'id_member'            => $member->id_member,
            'member_id'            => $member->member_id,
            'nama_member'          => $member->nama_member,
            /** The member's regular balance now */
            'sisa_deposit_reguler' => $member->sisa_deposit_reguler,
            /** The kasir who recorded the transaction */
            'nama_pegawai'         => $transaksi->pegawai?->nama_pegawai,
            'alasan'               => $this->alasan,
            /** 0 pending, 1 approved, 2 rejected */
            'status'               => $this->status,
            /** The kasir who asked */
            'diajukan_oleh'        => $this->requestedBy?->nama_pegawai,
            'diajukan_pada'        => $this->created_at?->toDateTimeString(),
            'diputuskan_oleh'      => $this->decidedBy?->nama_pegawai,
            'diputuskan_pada'      => $this->decided_at?->toDateTimeString(),
        ];
    }
}
