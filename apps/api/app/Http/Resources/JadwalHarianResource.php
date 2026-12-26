<?php

namespace App\Http\Resources;

use App\Enums\LeaveStatus;
use App\Models\Instruktur;
use App\Models\JadwalHarian;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A session with its class, the instructor who teaches it and its status.
 * Load it with withDetails(), the leave and the places taken (see
 * JadwalHarianController).
 *
 * @mixin JadwalHarian
 */
class JadwalHarianResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $izin = $this->izin->firstWhere('konfirmasi', LeaveStatus::Approved);
        $user = $request->user();
        $own = $user instanceof Instruktur ? $this->izin->firstWhere('id_instruktur', $user->id_instruktur) : null;
        // A leave reason is personal: only staff and the instructor who asked see it
        $mayRead = $user instanceof Pegawai
            || ($user instanceof Instruktur && $user->id_instruktur === $izin?->id_instruktur);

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
            /** The approved leave reason, for staff and the instructor who asked */
            'keterangan'                => $mayRead ? $izin?->detail_izin : null,
            /** The signed-in instructor's latest leave request: 0 pending, 1 approved, 2 rejected, null without one */
            'status_izin'               => $own?->konfirmasi,
            /** Members who booked it; for Libur, those whose booking it cancelled */
            'jumlah_peserta'            => (int) $this->jumlah_peserta,
            /** Places left */
            'sisa_tempat'               => (int) max(0, config('gym.kelas.capacity') - (int) $this->terisi),
        ];
    }
}
