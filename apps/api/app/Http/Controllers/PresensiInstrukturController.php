<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Services\AttendanceService;
use App\Services\ScheduleService;

class PresensiInstrukturController extends Controller
{
    public function index()
    {
        $today = Carbon::today()->toDateString();

        // Today's sessions that take place, with the instructor who teaches them
        $data = DB::table('jadwal_harian')
            ->join('kelas', 'jadwal_harian.id_kelas', '=', 'kelas.id_kelas')
            ->join('instruktur', 'instruktur.id_instruktur', '=', DB::raw(ScheduleService::teacherSql()))
            ->select(
                'instruktur.id_instruktur',
                'instruktur.nama_instruktur',
                'kelas.id_kelas',
                'kelas.nama_kelas',
                'jadwal_harian.id_jadwal_harian',
                'jadwal_harian.jam'
            )
            ->where('jadwal_harian.hari', $today)
            ->where('jadwal_harian.status', '!=', ScheduleService::LIBUR)
            ->orderBy('jadwal_harian.jam')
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
    public function store(Request $request, AttendanceService $attendance)
    {
        $validated = $request->validate([
            'id_jadwal_harian' => 'required|exists:jadwal_harian,id_jadwal_harian',
            'mulai_kelas'      => 'required|date_format:H:i',
            'selesai_kelas'    => 'required|date_format:H:i|after:mulai_kelas',
        ]);

        $presensi = $attendance->recordInstruktur(
            (int) $validated['id_jadwal_harian'],
            $validated['mulai_kelas'],
            $validated['selesai_kelas']
        );

        return response()->json([
            'message' => 'Presensi Instruktur berhasil dicatat.',
            'data'    => $presensi,
        ], 201);
    }
}
