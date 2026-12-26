<?php

namespace App\Http\Controllers;

use App\Enums\ClassBookingStatus;
use App\Models\JadwalHarian;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PresensiInstrukturController extends Controller
{
    public function __construct(private AttendanceService $attendance) {}

    /**
     * The sessions of a day that take place (today unless ?tanggal=), with
     * the instructor who teaches them and their attendance. ?terlewat=1
     * gives those of the previous days instead that can still be recorded
     * and are missing the instructor's times, or have bookings but nobody
     * present.
     */
    public function index(Request $request)
    {
        $request->validate([
            'tanggal'  => 'nullable|date_format:Y-m-d',
            'terlewat' => 'nullable|boolean',
        ]);

        $terlewat = $request->boolean('terlewat');
        $today = Carbon::today();
        $data = JadwalHarian::withDetails()
            ->with('presensiInstruktur.pegawai')
            ->withCount([
                'bookings as terisi'       => fn ($q) => $q->whereIn('status', ClassBookingStatus::holdingPlace()),
                'bookings as jumlah_hadir' => fn ($q) => $q->where('status', ClassBookingStatus::Attended),
            ])
            ->takingPlace()
            ->when(
                $terlewat,
                fn ($q) => $q->whereBetween('hari', [
                    $today->copy()->subDays((int) config('gym.presensi.susulan_hari'))->toDateString(),
                    $today->copy()->subDay()->toDateString(),
                ]),
                fn ($q) => $q->onDate((string) ($request->query('tanggal') ?? $today->toDateString())),
            )
            ->orderBy('hari')
            ->orderBy('jam')
            ->get()
            ->when($terlewat, fn ($sessions) => $sessions->filter(fn (JadwalHarian $s) => $s->presensiInstruktur?->selesai_kelas === null
                || ($s->terisi > 0 && $s->jumlah_hadir === 0))->values())
            ->map(function (JadwalHarian $session) {
                $presensi = $session->presensiInstruktur;

                return [
                    'id_instruktur'    => $session->teacherId(),
                    'nama_instruktur'  => $session->teacher()?->nama_instruktur,
                    'id_kelas'         => $session->id_kelas,
                    'nama_kelas'       => $session->kelas->nama_kelas,
                    'id_jadwal_harian' => $session->id_jadwal_harian,
                    'hari'             => $session->hari->toDateString(),
                    'jam'              => $session->jam,
                    'mulai_kelas'      => $presensi?->mulai_kelas,
                    /** null while the class is running */
                    'selesai_kelas'    => $presensi?->selesai_kelas,
                    'terlambat_menit'  => $presensi?->terlambat_menit,
                    /** The staff member who recorded or last corrected the times */
                    'dicatat_oleh'     => $presensi?->pegawai?->nama_pegawai,
                    'dicatat_pada'     => $presensi?->dicatat_pada?->toDateTimeString(),
                    /** From and until when (H:i) the class can be started with one tap, on its date */
                    'mulai_dari'       => $session->startOpensAt()->format('H:i'),
                    'mulai_sampai'     => $session->endsAt()->format('H:i'),
                    /** Whether the times can be typed or changed now */
                    'bisa_diisi'       => (bool) ($presensi ? $this->attendance->correctable($session, $presensi) : $session->attendanceOpen()),
                    /** Members booked, and those marked present */
                    'jumlah_peserta'   => (int) $session->terisi,
                    'jumlah_hadir'     => (int) $session->jumlah_hadir,
                ];
            });

        return $this->ok($data, 'Data Kelas Berhasil Ditampilkan!');
    }

    /**
     * The MO types when a session started and ended, once, up to two days
     * after it. Lateness is stored on the row and credited to the instructor
     * who taught: the substitute when the session is Digantikan (BR-22).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_jadwal_harian' => 'bail|required|integer|exists:jadwal_harian,id_jadwal_harian',
            'mulai_kelas'      => 'required|date_format:H:i',
            'selesai_kelas'    => 'required|date_format:H:i|after:mulai_kelas',
        ]);

        $presensi = $this->attendance->recordInstruktur(
            (int) $validated['id_jadwal_harian'],
            $validated['mulai_kelas'],
            $validated['selesai_kelas'],
            $this->cashierId($request),
        );

        return $this->ok($presensi, 'Presensi Instruktur berhasil dicatat.', 201);
    }

    /**
     * The class starts now, by the server's clock.
     */
    public function mulai(Request $request, JadwalHarian $jadwalHarian)
    {
        $presensi = $this->attendance->startInstruktur($jadwalHarian->id_jadwal_harian, $this->cashierId($request));

        return $this->ok($presensi, 'Kelas dimulai.', 201);
    }

    /**
     * The running class ends now, by the server's clock.
     */
    public function selesai(JadwalHarian $jadwalHarian)
    {
        return $this->ok($this->attendance->finishInstruktur($jadwalHarian->id_jadwal_harian), 'Kelas selesai.');
    }

    /**
     * Correct the times of a session, on its date or the day they were
     * recorded. selesai_kelas may be left out while the class is running.
     */
    public function update(Request $request, JadwalHarian $jadwalHarian)
    {
        $validated = $request->validate([
            'mulai_kelas'   => 'required|date_format:H:i',
            'selesai_kelas' => 'nullable|date_format:H:i|after:mulai_kelas',
        ]);

        $presensi = $this->attendance->correctInstruktur(
            $jadwalHarian->id_jadwal_harian,
            $validated['mulai_kelas'],
            $validated['selesai_kelas'] ?? null,
            $this->cashierId($request),
        );

        return $this->ok($presensi, 'Presensi Instruktur berhasil dikoreksi.');
    }
}
