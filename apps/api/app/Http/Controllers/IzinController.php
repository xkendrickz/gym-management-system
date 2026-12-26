<?php

namespace App\Http\Controllers;

use App\Enums\ClassBookingStatus;
use App\Enums\LeaveStatus;
use App\Http\Resources\IzinResource;
use App\Models\Instruktur;
use App\Models\Izin;
use App\Models\Pegawai;
use App\Services\LeaveService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IzinController extends Controller
{
    public function __construct(private LeaveService $leave) {}

    /**
     * What a leave answer shows, with how many members booked the session.
     *
     * @return array<int|string, mixed>
     */
    private function details(): array
    {
        return [
            'instruktur',
            'jadwalHarian' => fn ($q) => $q->with('kelas')->withCount([
                'bookings as jumlah_booking' => fn ($q) => $q->where('status', ClassBookingStatus::Booked),
            ]),
            'decidedBy',
        ];
    }

    /**
     * Leave requests, pending first; ?konfirmasi=0 (or a list, 1,2) narrows
     * to those states.
     */
    public function index(Request $request)
    {
        $request->validate(['konfirmasi' => ['nullable', 'regex:/^[012](,[012])*$/']]);

        $izin = Izin::with($this->details())
            ->when($request->filled('konfirmasi'), fn ($q) => $q->whereIn('konfirmasi', array_map('intval', explode(',', $request->konfirmasi))))
            ->orderBy('konfirmasi')
            ->orderByDesc('tanggal_izin')
            ->orderByDesc('id_izin');

        $page = $this->paginate($izin, $request);

        return $this->page(IzinResource::collection($page->items()), $page);
    }

    /**
     * An instructor asks leave for one of their own sessions, at least H-1.
     * The date comes from the session; tanggal_izin in the body is ignored.
     */
    public function store(Request $request)
    {
        $request->validate([
            'id_jadwal_harian' => 'bail|required|integer|exists:jadwal_harian,id_jadwal_harian',
            'detail_izin'      => 'required|string|max:500',
        ]);

        $user = $request->user();
        if (!$user instanceof Instruktur) {
            abort(403);
        }

        $izin = $this->leave->request($user->id_instruktur, (int) $request->id_jadwal_harian, $request->detail_izin);

        $izin->load($this->details());

        return $this->ok(new IzinResource($izin), 'Izin berhasil diajukan.', 201);
    }

    /**
     * Approve (konfirmasi = 1, the default) or reject (konfirmasi = 2) a
     * pending request. On approval, id_instruktur_pengganti names a
     * substitute; without one the session becomes Libur and its bookings are
     * refunded.
     */
    public function update(Request $request, Izin $izin)
    {
        $request->validate([
            'konfirmasi'              => 'nullable|in:1,2',
            'id_instruktur_pengganti' => ['bail', 'nullable', 'integer', Rule::exists('instruktur', 'id_instruktur')->whereNull('deleted_at')],
        ]);

        $konfirmasi = LeaveStatus::from((int) $request->input('konfirmasi', LeaveStatus::Approved->value));
        $user = $request->user();

        $izin = $this->leave->decide(
            $izin->id_izin,
            $konfirmasi,
            $user instanceof Pegawai ? $user->id_pegawai : null,
            $request->filled('id_instruktur_pengganti') ? (int) $request->id_instruktur_pengganti : null
        );

        $izin->load($this->details());

        return $this->ok(
            new IzinResource($izin),
            $konfirmasi === LeaveStatus::Approved ? 'Izin berhasil dikonfirmasi.' : 'Izin ditolak.',
        );
    }
}
