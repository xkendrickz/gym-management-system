<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Instruktur;
use App\Services\BookingService;
use App\Services\ScheduleService;

class PresensiKelasController extends Controller
{
    public function __construct(private ScheduleService $schedule)
    {
    }

    public function index()
    {
        $data = DB::table('presensi_kelas')
            ->join('booking_kelas', 'presensi_kelas.id_booking_kelas', '=', 'booking_kelas.id_booking_kelas')
            ->join('member', 'booking_kelas.id_member', '=', 'member.id_member')
            ->join('jadwal_harian', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->join('instruktur', 'instruktur.id_instruktur', '=', DB::raw(ScheduleService::teacherSql()))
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

    /**
     * Today's participants of the sessions an instructor teaches.
     */
    public function show(Request $request, $id_instruktur)
    {
        $this->abortUnlessSelf($request, $id_instruktur);

        $data = DB::table('booking_kelas')
            ->join('member', 'booking_kelas.id_member', '=', 'member.id_member')
            ->join('jadwal_harian', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->join('instruktur', 'instruktur.id_instruktur', '=', DB::raw(ScheduleService::teacherSql()))
            ->select(
                'kelas.nama_kelas',
                'instruktur.nama_instruktur',
                'member.nama_member',
                'booking_kelas.id_booking_kelas',
                'booking_kelas.jenis',
                'booking_kelas.status',
            )
            ->whereRaw(ScheduleService::teacherSql() . ' = ?', [(int) $id_instruktur])
            ->where('jadwal_harian.hari', Carbon::today()->toDateString())
            ->where('jadwal_harian.status', '!=', ScheduleService::LIBUR)
            ->whereIn('booking_kelas.status', [BookingService::KELAS_BOOKED, BookingService::KELAS_ATTENDED])
            ->get();

        return response()->json([
            'message' => 'Data Presensi Kelas Berhasil Ditampilkan!',
            'data'    => $data,
        ]);
    }

    /**
     * The instructor marks a member present in today's session they teach.
     */
    public function update(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $booking = DB::table('booking_kelas')->where('id_booking_kelas', $id)->lockForUpdate()->first();

            if (!$booking) {
                return response()->json(['message' => 'Booking tidak ditemukan.'], 404);
            }

            $session = $this->schedule->find((int) $booking->id_jadwal_harian);
            $user = $request->user();
            if ($user instanceof Instruktur && ScheduleService::teacher($session) !== (int) $user->id_instruktur) {
                return response()->json(['message' => 'Anda bukan instruktur kelas ini.'], 403);
            }

            if ((int) $booking->status === BookingService::KELAS_ATTENDED) {
                return response()->json(['message' => 'Member sudah presensi untuk kelas ini.'], 409);
            }
            if ((int) $booking->status !== BookingService::KELAS_BOOKED) {
                return response()->json(['message' => 'Booking ini sudah dibatalkan.'], 400);
            }
            if (Carbon::parse($session->hari)->toDateString() !== Carbon::today()->toDateString()) {
                return response()->json(['message' => 'Presensi hanya bisa dicatat pada hari kelas.'], 400);
            }

            DB::table('booking_kelas')
                ->where('id_booking_kelas', $id)
                ->update(['status' => BookingService::KELAS_ATTENDED]);

            $now      = Carbon::now();
            $no_struk = $now->format('y.m') . '.' . $id;

            // The receipt prints these values, so store them now (NFR-DAT-02)
            $paket = $booking->id_deposit_paket
                ? DB::table('deposit_paket')->where('id_deposit_paket', $booking->id_deposit_paket)->first()
                : null;

            DB::table('presensi_kelas')->insert([
                'id_booking_kelas'     => $id,
                'no_struk'             => $no_struk,
                'tanggal'              => $now->format('Y-m-d H:i:s'),
                'harga'                => $booking->harga,
                'sisa_deposit_reguler' => $booking->jenis === 'reguler'
                    ? DB::table('member')->where('id_member', $booking->id_member)->value('sisa_deposit_reguler')
                    : null,
                'sisa_paket'           => $paket?->jumlah_deposit_paket,
                'berlaku_sampai'       => $paket?->berlaku_sampai,
            ]);

            return response()->json(['message' => 'Presensi Kelas berhasil dicatat.']);
        });
    }

    /**
     * A class attendance receipt, printed from the values stored when
     * attendance was marked.
     */
    public function cetakStruk($id)
    {
        $data = DB::table('presensi_kelas')
            ->join('booking_kelas', 'presensi_kelas.id_booking_kelas', '=', 'booking_kelas.id_booking_kelas')
            ->join('member', 'booking_kelas.id_member', '=', 'member.id_member')
            ->join('jadwal_harian', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->join('instruktur', 'instruktur.id_instruktur', '=', DB::raw(ScheduleService::teacherSql()))
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->select(
                'presensi_kelas.no_struk',
                'presensi_kelas.tanggal',
                'booking_kelas.jenis',
                'member.member_id',
                'member.nama_member',
                'kelas.nama_kelas',
                'instruktur.nama_instruktur',
                'presensi_kelas.harga as tarif',
                'presensi_kelas.sisa_deposit_reguler',
                'presensi_kelas.sisa_paket as sisa_deposit_paket',
                'presensi_kelas.berlaku_sampai'
            )
            ->where('presensi_kelas.id_presensi_kelas', $id)
            ->first();

        if (!$data) {
            return response()->json(['message' => 'Data tidak ditemukan.'], 404);
        }

        $data->tanggal = Carbon::parse($data->tanggal)->format('d/m/Y H:i');

        return response()->json([
            'message' => 'Data Struk Berhasil Ditampilkan!',
            'data'    => $data,
        ]);
    }
}
