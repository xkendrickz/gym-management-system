<?php

namespace App\Http\Controllers;

use App\Enums\ClassBookingStatus;
use App\Enums\LeaveStatus;
use App\Enums\SessionStatus;
use App\Http\Resources\JadwalHarianResource;
use App\Models\BookingKelas;
use App\Models\Instruktur;
use App\Models\JadwalHarian;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JadwalHarianController extends Controller
{
    public function __construct(private ScheduleService $schedule) {}

    /**
     * Sessions with their class, teacher, places taken, the approved leave
     * and, for an instructor, their own leave requests, newest first.
     *
     * @return Builder<JadwalHarian>
     */
    private function sessions(): Builder
    {
        $user = request()->user();
        $idInstruktur = $user instanceof Instruktur ? $user->id_instruktur : null;

        return JadwalHarian::withDetails()
            ->with([
                'izin' => fn ($q) => $q
                    ->where(fn ($q) => $q
                        ->where('konfirmasi', LeaveStatus::Approved)
                        ->when($idInstruktur, fn ($q) => $q->orWhere('id_instruktur', $idInstruktur)))
                    ->orderByDesc('id_izin'),
            ])
            ->withCount([
                'bookings as terisi'         => fn ($q) => $q->whereIn('status', ClassBookingStatus::holdingPlace()),
                'bookings as jumlah_peserta' => fn ($q) => $q->whereIn('status', ClassBookingStatus::participants()),
            ]);
    }

    /**
     * The sessions of the next 7 days, or of ?tanggal=; ?id_instruktur=
     * narrows to the sessions an instructor teaches (FR-SCH-04).
     */
    public function index(Request $request)
    {
        $request->validate([
            'tanggal'       => 'nullable|date_format:Y-m-d',
            'id_instruktur' => 'nullable|integer',
        ]);

        $tanggal = $request->query('tanggal');
        $start = $tanggal ?: Carbon::today()->toDateString();
        $end = $tanggal ?: Carbon::today()->addDays(7)->toDateString();

        $data = $this->sessions()
            ->whereBetween('hari', [$start, $end])
            ->when($request->filled('id_instruktur'), fn ($q) => $q->taughtBy((int) $request->query('id_instruktur')))
            ->orderBy('hari')
            ->orderBy('jam')
            ->get();

        // Bounded by its 7-day window, so it is not paginated
        return $this->ok(JadwalHarianResource::collection($data), 'Jadwal Harian');
    }

    /**
     * The signed-in instructor's sessions of the next 7 days: those they
     * teach, and those they asked leave for, also when a substitute has
     * taken over.
     */
    public function mine(Request $request)
    {
        $idInstruktur = $this->instrukturId($request);

        $data = $this->sessions()
            ->whereBetween('hari', [Carbon::today()->toDateString(), Carbon::today()->addDays(7)->toDateString()])
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $q) => $q->taughtBy($idInstruktur))
                ->orWhereHas('izin', fn ($q) => $q->where('id_instruktur', $idInstruktur)))
            ->orderBy('hari')
            ->orderBy('jam')
            ->get();

        return $this->ok(JadwalHarianResource::collection($data), 'Jadwal Harian');
    }

    /**
     * Generate the sessions of the coming seven days. Sessions that already
     * exist are kept, so running it twice adds nothing.
     */
    public function store()
    {
        $created = $this->schedule->generateWeek();

        return $this->ok(
            ['dibuat' => $created],
            $created > 0 ? "Jadwal Harian berhasil di-generate ({$created} jadwal baru)." : 'Jadwal Harian minggu ini sudah ada.',
            201,
        );
    }

    public function show($id)
    {
        $session = $this->sessions()->find((int) $id);
        if (!$session) {
            return response()->json(['message' => 'Jadwal Harian tidak ditemukan.'], 404);
        }

        return $this->ok(new JadwalHarianResource($session), 'Jadwal Harian');
    }

    /**
     * The members who booked a session, with their phone numbers, so staff
     * can tell them about a change. A Libur session lists those whose booking
     * it cancelled.
     */
    public function peserta(JadwalHarian $jadwalHarian)
    {
        $bookings = $jadwalHarian->bookings()
            ->with('member', 'presensi.pegawai')
            ->whereIn('status', ClassBookingStatus::participants())
            ->get()
            ->sortBy(fn (BookingKelas $b) => mb_strtolower($b->member->nama_member))
            ->values();

        return $this->ok($bookings->map(fn (BookingKelas $b) => [
            'id_booking_kelas' => $b->id_booking_kelas,
            'member_id'        => $b->member->member_id,
            'nama_member'      => $b->member->nama_member,
            'telepon'          => $b->member->telepon,
            /** 0 booked, 1 present, 3 cancelled because the session became Libur */
            'status'           => $b->status,
            /** The MO who marked them present, null when the instructor did */
            'dicatat_oleh'     => $b->presensi?->pegawai?->nama_pegawai,
        ]), 'Peserta kelas');
    }

    /**
     * Mark a session Libur (cancels and refunds its bookings), name a
     * substitute (Digantikan), or go back to the scheduled instructor.
     */
    public function update(Request $request, JadwalHarian $jadwalHarian)
    {
        $names = ['Normal' => SessionStatus::Normal, 'Libur' => SessionStatus::Libur, 'Digantikan' => SessionStatus::Digantikan];
        $request->validate([
            'status'                  => ['required', Rule::in([...array_keys($names), '0', '1', '2', 0, 1, 2])],
            'id_instruktur_pengganti' => [
                Rule::requiredIf(fn () => in_array($request->status, ['Digantikan', '2', 2], true)),
                'bail',
                'nullable',
                'integer',
                Rule::exists('instruktur', 'id_instruktur')->whereNull('deleted_at'),
            ],
        ]);

        $status = $names[$request->status] ?? SessionStatus::from((int) $request->status);
        $id = $jadwalHarian->id_jadwal_harian;

        match ($status) {
            SessionStatus::Libur      => $this->schedule->setLibur($id),
            SessionStatus::Digantikan => $this->schedule->setPengganti($id, (int) $request->id_instruktur_pengganti),
            SessionStatus::Normal     => $this->schedule->setPengganti($id, null),
        };

        return $this->ok(new JadwalHarianResource($this->sessions()->find($id)), 'Status Jadwal Harian berhasil diupdate.');
    }
}
