<?php

namespace App\Http\Controllers;

use App\Models\JadwalHarian;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PresensiInstrukturController extends Controller
{
    /**
     * Today's sessions that take place, with the instructor who teaches
     * them and whether their attendance is recorded.
     */
    public function index()
    {
        $data = JadwalHarian::withDetails()
            ->with('presensiInstruktur')
            ->onDate(Carbon::today())
            ->takingPlace()
            ->orderBy('jam')
            ->get()
            ->map(fn (JadwalHarian $session) => [
                'id_instruktur'    => $session->teacherId(),
                'nama_instruktur'  => $session->teacher()?->nama_instruktur,
                'id_kelas'         => $session->id_kelas,
                'nama_kelas'       => $session->kelas->nama_kelas,
                'id_jadwal_harian' => $session->id_jadwal_harian,
                'jam'              => $session->jam,
                'mulai_kelas'      => $session->presensiInstruktur?->mulai_kelas,
                'selesai_kelas'    => $session->presensiInstruktur?->selesai_kelas,
                'terlambat_menit'  => $session->presensiInstruktur?->terlambat_menit,
            ]);

        return $this->ok($data, 'Data Kelas Berhasil Ditampilkan!');
    }

    /**
     * The MO records when a session started and ended, once, on the session
     * date. Lateness is stored on the row and credited to the instructor who
     * taught: the substitute when the session is Digantikan (BR-22).
     */
    public function store(Request $request, AttendanceService $attendance)
    {
        $validated = $request->validate([
            'id_jadwal_harian' => 'bail|required|integer|exists:jadwal_harian,id_jadwal_harian',
            'mulai_kelas'      => 'required|date_format:H:i',
            'selesai_kelas'    => 'required|date_format:H:i|after:mulai_kelas',
        ]);

        $presensi = $attendance->recordInstruktur(
            (int) $validated['id_jadwal_harian'],
            $validated['mulai_kelas'],
            $validated['selesai_kelas']
        );

        return $this->ok($presensi, 'Presensi Instruktur berhasil dicatat.', 201);
    }

    /**
     * Correct the recorded times of a session, on the session date only.
     */
    public function update(Request $request, JadwalHarian $jadwalHarian, AttendanceService $attendance)
    {
        $validated = $request->validate([
            'mulai_kelas'   => 'required|date_format:H:i',
            'selesai_kelas' => 'required|date_format:H:i|after:mulai_kelas',
        ]);

        $presensi = $attendance->correctInstruktur(
            $jadwalHarian->id_jadwal_harian,
            $validated['mulai_kelas'],
            $validated['selesai_kelas']
        );

        return $this->ok($presensi, 'Presensi Instruktur berhasil dikoreksi.');
    }
}
