<?php

namespace App\Http\Controllers;

use App\Support\Rupiah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HistoryController extends Controller
{
    public function historyMemberTransaksi(Request $request, $id)
    {
        $this->abortUnlessSelf($request, $id);

        $aktivasi = DB::table('aktivasi')
            ->select(DB::raw("'Aktivasi' as nama_aktivitas"), 'no_struk', 'tanggal_aktivasi as tanggal',
                'harga as nominal', DB::raw('NULL as sesi'), DB::raw('NULL as kelas'))
            ->where('id_member', $id);

        $depositKelas = DB::table('deposit_paket')
            ->join('kelas', 'deposit_paket.id_kelas', '=', 'kelas.id_kelas')
            ->select(DB::raw("'Deposit Paket' as nama_aktivitas"), 'deposit_paket.no_struk', 'deposit_paket.tanggal',
                'deposit_paket.harga as nominal', 'deposit_paket.deposit as sesi', 'kelas.nama_kelas as kelas')
            ->where('deposit_paket.id_member', $id);

        $depositReguler = DB::table('deposit_reguler')
            ->select(DB::raw("'Deposit Reguler' as nama_aktivitas"), 'no_struk', 'tanggal',
                'deposit as nominal', DB::raw('NULL as sesi'), DB::raw('NULL as kelas'))
            ->where('id_member', $id);

        // UNION ALL: two top-ups of the same amount on one day are two rows
        $data = $aktivasi
            ->unionAll($depositKelas)
            ->unionAll($depositReguler)
            ->orderBy('tanggal', 'desc')
            ->orderBy('no_struk', 'desc')
            ->get()
            ->map(function ($row) {
                $row->nominal = (float) $row->nominal;
                $row->sesi = $row->sesi === null ? null : (int) $row->sesi;
                // Display text, e.g. "Rp 3.000.000" or "5 sesi (Rp 500.000)"
                $row->harga = $row->sesi === null
                    ? Rupiah::format($row->nominal)
                    : "{$row->sesi} sesi (" . Rupiah::format($row->nominal) . ')';
                return $row;
            });

        return response()->json([
            'status' => 200,
            'data'   => $data,
        ]);
    }

    public function historyMemberPresensi(Request $request, $id)
    {
        $this->abortUnlessSelf($request, $id);

        $gyms = DB::table('booking_gym')
            ->select(
                DB::raw("'Gym' as nama_aktivitas"),
                'tanggal',
                'slot_waktu as jenis',
                DB::raw("CASE WHEN status = 1 THEN 'Hadir' WHEN status = 2 THEN 'Dibatalkan' ELSE 'Tidak Hadir' END as status"),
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
                DB::raw("CASE booking_kelas.status WHEN 1 THEN 'Hadir' WHEN 2 THEN 'Dibatalkan' WHEN 3 THEN 'Kelas Libur' ELSE 'Tidak Hadir' END as status"),
                'kelas.nama_kelas as kelas'
            )
            ->where('booking_kelas.id_member', $id);

        $data = $gyms->unionAll($kelass)->orderBy('tanggal', 'desc')->get();

        return response()->json([
            'status' => 200,
            'data'   => $data,
        ]);
    }

    public function historyInstruktur(Request $request, $id)
    {
        $this->abortUnlessSelf($request, $id);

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
            ->where('izin.konfirmasi', 1);

        $data = $presensis->unionAll($izins)->orderBy('hari', 'desc')->get();

        return response()->json([
            'status' => 200,
            'data'   => $data,
        ]);
    }
}
