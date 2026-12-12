<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\PresensiInstruktur;
use Carbon\Carbon;
use App\Services\ScheduleService;

class PresensiInstrukturController extends Controller
{
    public function index()
    {
        $today = Carbon::today()->toDateString();

        // Today's sessions that take place, with the instructor who teaches them
        $data = DB::table('jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->join('instruktur', 'instruktur.id_instruktur', '=', DB::raw(ScheduleService::teacherSql()))
            ->select(
                'instruktur.id_instruktur',
                'instruktur.nama_instruktur',
                'kelas.id_kelas',
                'kelas.nama_kelas',
                'jadwal_harian.id_jadwal_harian',
                'jadwal_umum.jam'
            )
            ->where('jadwal_harian.hari', $today)
            ->where('jadwal_harian.status', '!=', ScheduleService::LIBUR)
            ->orderBy('jadwal_umum.jam')
            ->get();

        return response()->json([
            'message' => 'Data Kelas Berhasil Ditampilkan!',
            'data'    => $data,
        ]);
    }

    /**
     * The MO records when a session started and ended, once, on the session
     * date. Lateness is stored on the row and credited to the instructor who
     * taught: the substitute when the session is Digantikan (BR-22).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_jadwal_harian' => 'required|exists:jadwal_harian,id_jadwal_harian',
            'mulai_kelas'      => 'required|date_format:H:i',
            'selesai_kelas'    => 'required|date_format:H:i|after:mulai_kelas',
        ]);

        return DB::transaction(function () use ($validated) {
            DB::table('jadwal_harian')->where('id_jadwal_harian', $validated['id_jadwal_harian'])->lockForUpdate()->first();
            $session = app(ScheduleService::class)->find((int) $validated['id_jadwal_harian']);

            if ((int) $session->status === ScheduleService::LIBUR) {
                return response()->json(['message' => 'Kelas ini diliburkan.'], 400);
            }
            if (Carbon::parse($session->hari)->toDateString() !== Carbon::today()->toDateString()) {
                return response()->json(['message' => 'Presensi instruktur hanya bisa dicatat pada hari kelas.'], 400);
            }
            if (DB::table('presensi_instruktur')->where('id_jadwal_harian', $session->id_jadwal_harian)->exists()) {
                return response()->json(['message' => 'Presensi instruktur untuk jadwal ini sudah dicatat.'], 409);
            }

            // The columns are timestamps, so anchor the H:i times to the class date
            $tanggal   = Carbon::parse($session->hari)->toDateString();
            $mulai     = Carbon::parse("{$tanggal} {$validated['mulai_kelas']}");
            $selesai   = Carbon::parse("{$tanggal} {$validated['selesai_kelas']}");
            $jadwalJam = ScheduleService::startsAt($session);
            $terlambat = $mulai->greaterThan($jadwalJam) ? (int) $jadwalJam->diffInMinutes($mulai) : 0;

            $presensi = PresensiInstruktur::create([
                'id_jadwal_harian' => $session->id_jadwal_harian,
                'id_instruktur'    => ScheduleService::teacher($session),
                'mulai_kelas'      => $mulai,
                'selesai_kelas'    => $selesai,
                'terlambat_menit'  => $terlambat,
            ]);

            return response()->json([
                'message' => 'Presensi Instruktur berhasil dicatat.',
                'data'    => $presensi,
            ], 201);
        });
    }
}
