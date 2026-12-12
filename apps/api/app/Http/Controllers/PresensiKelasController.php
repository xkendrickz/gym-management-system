<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PresensiKelasController extends Controller
{
    public function index()
    {
        $data = DB::table('presensi_kelas')
            ->join('booking_kelas', 'presensi_kelas.id_booking_kelas', '=', 'booking_kelas.id_booking_kelas')
            ->join('member', 'booking_kelas.id_member', '=', 'member.id_member')
            ->join('jadwal_harian', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->join('instruktur', 'jadwal_umum.id_instruktur', '=', 'instruktur.id_instruktur')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->select(
                'presensi_kelas.id_presensi_kelas',
                'presensi_kelas.no_struk',
                'presensi_kelas.tanggal',
                'booking_kelas.jenis',
                'booking_kelas.status',
                'jadwal_harian.hari',
                'kelas.nama_kelas',
                'instruktur.nama_instruktur',
                'member.nama_member'
            )
            ->orderBy('jadwal_harian.hari', 'asc')
            ->get();

        return response()->json([
            'message' => 'Data Presensi Kelas Berhasil Ditampilkan!',
            'data'    => $data,
        ]);
    }

    public function show(Request $request, $id_instruktur)
    {
        $this->abortUnlessSelf($request, $id_instruktur);

        $today = Carbon::today()->toDateString();

        $data = DB::table('booking_kelas')
            ->join('member', 'booking_kelas.id_member', '=', 'member.id_member')
            ->join('jadwal_harian', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->join('instruktur', 'jadwal_umum.id_instruktur', '=', 'instruktur.id_instruktur')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->select(
                'kelas.nama_kelas',
                'instruktur.nama_instruktur',
                'member.nama_member',
                'booking_kelas.id_booking_kelas',
                'booking_kelas.jenis',
                'booking_kelas.status',
            )
            ->where('instruktur.id_instruktur', $id_instruktur)
            ->where('jadwal_harian.hari', $today)
            ->get();

        return response()->json([
            'message' => 'Data Presensi Kelas Berhasil Ditampilkan!',
            'data'    => $data,
        ]);
    }

    public function update($id)
    {
        $booking = DB::table('booking_kelas')->where('id_booking_kelas', $id)->first();

        if (!$booking) {
            return response()->json(['message' => 'Booking tidak ditemukan.'], 404);
        }

        if ((int) $booking->status === 1) {
            return response()->json(['message' => 'Member sudah presensi untuk kelas ini.'], 409);
        }

        DB::table('booking_kelas')
            ->where('id_booking_kelas', $id)
            ->update(['status' => 1]);

        $now      = Carbon::now();
        $no_struk = $now->format('y.m') . '.' . $id;

        DB::table('presensi_kelas')->insert([
            'id_booking_kelas' => $id,
            'no_struk'         => $no_struk,
            'tanggal'          => $now->format('Y-m-d H:i:s'),
        ]);

        return response()->json(['message' => 'Presensi Kelas berhasil dicatat.']);
    }

    public function cetakStruk($id)
    {
        $data = DB::table('presensi_kelas')
            ->join('booking_kelas', 'presensi_kelas.id_booking_kelas', '=', 'booking_kelas.id_booking_kelas')
            ->join('member', 'booking_kelas.id_member', '=', 'member.id_member')
            ->join('jadwal_harian', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->join('instruktur', 'jadwal_umum.id_instruktur', '=', 'instruktur.id_instruktur')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->select(
                'presensi_kelas.no_struk',
                'presensi_kelas.tanggal',
                'booking_kelas.jenis',
                'member.member_id',
                'member.nama_member',
                'kelas.nama_kelas',
                'instruktur.nama_instruktur',
                'kelas.tarif',
                'member.id_member',
                'kelas.id_kelas',
                'member.sisa_deposit_reguler'
            )
            ->where('presensi_kelas.id_presensi_kelas', $id)
            ->first();

        if (!$data) {
            return response()->json(['message' => 'Data tidak ditemukan.'], 404);
        }

        // The member's package for this class, if any
        $paket = DB::table('deposit_paket')
            ->where('id_member', $data->id_member)
            ->where('id_kelas', $data->id_kelas)
            ->orderByDesc('berlaku_sampai')
            ->first();
        $data->sisa_deposit_paket = $paket ? (int) $paket->jumlah_deposit_paket : 0;
        $data->berlaku_sampai = $paket?->berlaku_sampai;
        unset($data->id_member, $data->id_kelas);

        // The tanggal column is a date, so there is no time to show
        $data->tanggal = Carbon::parse($data->tanggal)->format('d/m/Y');

        return response()->json([
            'message' => 'Data Struk Berhasil Ditampilkan!',
            'data'    => $data,
        ]);
    }
}