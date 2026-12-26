<?php

namespace App\Http\Controllers;

use App\Enums\ClassBookingStatus;
use App\Enums\GymBookingStatus;
use App\Enums\LeaveStatus;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HistoryController extends Controller
{
    public function historyMemberTransaksi(Request $request)
    {
        $id = $this->memberId($request);

        $aktivasi = DB::table('aktivasi')
            ->select(DB::raw("'Aktivasi' as nama_aktivitas"), 'no_struk', 'tanggal_aktivasi as tanggal',
                'harga as nominal', DB::raw('NULL as sesi'), DB::raw('NULL as kelas'), 'dibatalkan_pada')
            ->where('id_member', $id);

        $depositKelas = DB::table('deposit_paket')
            ->join('kelas', 'deposit_paket.id_kelas', '=', 'kelas.id_kelas')
            ->select(DB::raw("'Deposit Paket' as nama_aktivitas"), 'deposit_paket.no_struk', 'deposit_paket.tanggal',
                'deposit_paket.harga as nominal', 'deposit_paket.deposit as sesi', 'kelas.nama_kelas as kelas', 'deposit_paket.dibatalkan_pada')
            ->where('deposit_paket.id_member', $id);

        $depositReguler = DB::table('deposit_reguler')
            ->select(DB::raw("'Deposit Reguler' as nama_aktivitas"), 'no_struk', 'tanggal',
                'deposit as nominal', DB::raw('NULL as sesi'), DB::raw('NULL as kelas'), 'dibatalkan_pada')
            ->where('id_member', $id);

        // UNION ALL: two top-ups of the same amount on one day are two rows
        $rows = $aktivasi
            ->unionAll($depositKelas)
            ->unionAll($depositReguler)
            ->orderBy('tanggal', 'desc')
            ->orderBy('no_struk', 'desc');

        $page = $this->paginate($rows, $request);

        return $this->page(collect($page->items())->map(function ($row) {
            $nominal = (float) $row->nominal;
            $sesi = $row->sesi === null ? null : (int) $row->sesi;

            return [
                /** Aktivasi, Deposit Paket or Deposit Reguler */
                'nama_aktivitas' => (string) $row->nama_aktivitas,
                'no_struk'       => (string) $row->no_struk,
                'tanggal'        => (string) $row->tanggal,
                'nominal'        => $nominal,
                /** Sessions bought, for a package */
                'sesi'           => $sesi,
                'kelas'          => $row->kelas === null ? null : (string) $row->kelas,
                /** Voided by the MO, so it no longer counts */
                'dibatalkan'     => $row->dibatalkan_pada !== null,
                /** Display text, e.g. "Rp 3.000.000" or "5 sesi (Rp 500.000)" */
                'harga'          => $sesi === null ? Rupiah::format($nominal) : "{$sesi} sesi (" . Rupiah::format($nominal) . ')',
            ];
        }), $page);
    }

    public function historyMemberPresensi(Request $request)
    {
        $id = $this->memberId($request);

        // A booking for today or later has not been missed yet
        $today = Carbon::today()->toDateString();

        $gyms = DB::table('booking_gym')
            ->select(
                DB::raw("'Gym' as nama_aktivitas"),
                'tanggal',
                'slot_waktu as jenis',
                DB::raw('CASE WHEN status = ' . GymBookingStatus::Attended->value . " THEN 'Hadir' WHEN status = " . GymBookingStatus::Cancelled->value . " THEN 'Dibatalkan' WHEN tanggal >= '{$today}' THEN 'Terdaftar' ELSE 'Tidak Hadir' END as status"),
                DB::raw('NULL as kelas')
            )
            ->where('id_member', $id);

        $kelass = DB::table('booking_kelas')
            ->join('jadwal_harian', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('kelas', 'jadwal_harian.id_kelas', '=', 'kelas.id_kelas')
            ->select(
                DB::raw("'Kelas' as nama_aktivitas"),
                'jadwal_harian.hari as tanggal',
                'booking_kelas.jenis',
                DB::raw('CASE WHEN booking_kelas.status = ' . ClassBookingStatus::Attended->value . " THEN 'Hadir' WHEN booking_kelas.status = " . ClassBookingStatus::Cancelled->value . " THEN 'Dibatalkan' WHEN booking_kelas.status = " . ClassBookingStatus::Libur->value . " THEN 'Kelas Libur' WHEN jadwal_harian.hari >= '{$today}' THEN 'Terdaftar' ELSE 'Tidak Hadir' END as status"),
                'kelas.nama_kelas as kelas'
            )
            ->where('booking_kelas.id_member', $id);

        $page = $this->paginate($gyms->unionAll($kelass)->orderBy('tanggal', 'desc')->orderBy('nama_aktivitas'), $request);

        return $this->page(collect($page->items())->map(fn ($row) => [
            /** Gym or Kelas */
            'nama_aktivitas' => (string) $row->nama_aktivitas,
            'tanggal'        => Carbon::parse($row->tanggal)->toDateString(),
            /** The gym slot, or how a class was paid (paket or reguler) */
            'jenis'          => (string) $row->jenis,
            /** Terdaftar (today or later), Hadir, Tidak Hadir, Dibatalkan or Kelas Libur */
            'status'         => (string) $row->status,
            'kelas'          => $row->kelas === null ? null : (string) $row->kelas,
        ]), $page);
    }

    public function historyInstruktur(Request $request)
    {
        $id = $this->instrukturId($request);

        // Sessions this instructor taught, with minutes late per session
        $presensis = DB::table('presensi_instruktur')
            ->join('jadwal_harian', 'presensi_instruktur.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('kelas', 'jadwal_harian.id_kelas', '=', 'kelas.id_kelas')
            ->select('kelas.nama_kelas', 'jadwal_harian.hari',
                'presensi_instruktur.mulai_kelas', 'presensi_instruktur.selesai_kelas',
                'presensi_instruktur.terlambat_menit',
                DB::raw('NULL as izin'))
            ->where('presensi_instruktur.id_instruktur', $id);

        $izins = DB::table('izin')
            ->join('jadwal_harian', 'izin.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('kelas', 'jadwal_harian.id_kelas', '=', 'kelas.id_kelas')
            ->select('kelas.nama_kelas', 'jadwal_harian.hari',
                DB::raw('NULL as mulai_kelas'), DB::raw('NULL as selesai_kelas'),
                DB::raw('NULL as terlambat_menit'),
                'izin.detail_izin as izin')
            ->where('izin.id_instruktur', $id)
            ->where('izin.konfirmasi', LeaveStatus::Approved->value);

        $page = $this->paginate($presensis->unionAll($izins)->orderBy('hari', 'desc')->orderBy('nama_kelas'), $request);

        return $this->page(collect($page->items())->map(fn ($row) => [
            'nama_kelas'      => (string) $row->nama_kelas,
            'hari'            => Carbon::parse($row->hari)->toDateString(),
            'mulai_kelas'     => $row->mulai_kelas === null ? null : (string) $row->mulai_kelas,
            'selesai_kelas'   => $row->selesai_kelas === null ? null : (string) $row->selesai_kelas,
            'terlambat_menit' => $row->terlambat_menit === null ? null : (int) $row->terlambat_menit,
            /** The approved leave reason, on a row for leave instead of a taught session */
            'izin'            => $row->izin === null ? null : (string) $row->izin,
        ]), $page);
    }
}
