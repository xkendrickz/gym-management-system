<?php

namespace App\Http\Controllers;

use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JadwalHarianController extends Controller
{
    public function __construct(private ScheduleService $schedule)
    {
    }

    /**
     * Sessions with their class, the instructor who teaches them and their
     * status. `status` is null for a normal or Digantikan session and the
     * leave reason (or "Libur") for a Libur one, which older app versions
     * read; `status_jadwal` is 0 normal, 1 Libur, 2 Digantikan.
     */
    private function sessions()
    {
        $approvedReason = DB::table('izin')
            ->select('detail_izin')
            ->whereColumn('izin.id_jadwal_harian', 'jadwal_harian.id_jadwal_harian')
            ->where('izin.konfirmasi', 1)
            ->orderByDesc('izin.id_izin')
            ->limit(1);

        return DB::table('jadwal_harian')
            ->join('kelas', 'jadwal_harian.id_kelas', '=', 'kelas.id_kelas')
            ->join('instruktur as jadwal_instruktur', 'jadwal_harian.id_instruktur', '=', 'jadwal_instruktur.id_instruktur')
            ->leftJoin('instruktur as pengganti', 'jadwal_harian.id_instruktur_pengganti', '=', 'pengganti.id_instruktur')
            ->select(
                'jadwal_harian.id_jadwal_harian',
                'jadwal_harian.hari',
                'jadwal_harian.jam',
                'kelas.id_kelas',
                'kelas.nama_kelas',
                'kelas.tarif',
                'jadwal_harian.id_instruktur',
                DB::raw('COALESCE(pengganti.nama_instruktur, jadwal_instruktur.nama_instruktur) as nama_instruktur'),
                'jadwal_instruktur.nama_instruktur as nama_instruktur_jadwal',
                'jadwal_harian.id_instruktur_pengganti',
                'pengganti.nama_instruktur as nama_instruktur_pengganti',
                'jadwal_harian.status as status_jadwal'
            )
            ->selectSub($approvedReason, 'keterangan');
    }

    private function present($row)
    {
        $row->status_jadwal = (int) $row->status_jadwal;
        $row->status = $row->status_jadwal === ScheduleService::LIBUR ? ($row->keterangan ?: 'Libur') : null;
        $row->label_status = ScheduleService::LABELS[$row->status_jadwal] ?? null;
        return $row;
    }

    public function index(Request $request)
    {
        $tanggal      = $request->query('tanggal');
        $idInstruktur = $request->query('id_instruktur');

        $start = $tanggal ?: Carbon::today()->toDateString();
        $end   = $tanggal ?: Carbon::today()->addDays(7)->toDateString();

        $query = $this->sessions()->whereBetween('jadwal_harian.hari', [$start, $end]);

        if ($idInstruktur) {
            $query->whereRaw(ScheduleService::teacherSql() . ' = ?', [(int) $idInstruktur]);
        }

        $data = $query
            ->orderBy('jadwal_harian.hari')
            ->orderBy('jadwal_harian.jam')
            ->get()
            ->map(fn ($row) => $this->present($row));

        return response()->json([
            'status'    => 200,
            'totaldata' => $data->count(),
            'data'      => $data,
        ]);
    }

    /**
     * Generate the sessions of the coming seven days. Sessions that already
     * exist are kept, so running it twice adds nothing.
     */
    public function store()
    {
        $created = $this->schedule->generateWeek();

        return response()->json([
            'message' => $created > 0
                ? "Jadwal Harian berhasil di-generate ({$created} jadwal baru)."
                : 'Jadwal Harian minggu ini sudah ada.',
            'data'    => ['dibuat' => $created],
        ], 201);
    }

    public function show($id)
    {
        $data = $this->sessions()
            ->where('jadwal_harian.id_jadwal_harian', $id)
            ->get()
            ->map(fn ($row) => $this->present($row));

        if ($data->isEmpty()) {
            return response()->json(['message' => 'Jadwal Harian tidak ditemukan.'], 404);
        }

        return response()->json([
            'status' => 200,
            'data'   => $data,
        ]);
    }

    /**
     * Mark a session Libur (cancels and refunds its bookings), name a
     * substitute (Digantikan), or go back to the scheduled instructor.
     */
    public function update(Request $request, $id)
    {
        $this->schedule->find((int) $id) ?? abort(404);

        $statuses = ['Libur' => ScheduleService::LIBUR, 'Digantikan' => ScheduleService::DIGANTIKAN, 'Normal' => ScheduleService::NORMAL];
        $request->validate([
            'status'                  => ['required', Rule::in(array_merge(array_keys($statuses), ['0', '1', '2', 0, 1, 2]))],
            'id_instruktur_pengganti' => 'nullable|exists:instruktur,id_instruktur,deleted_at,NULL',
        ]);

        $status = $statuses[$request->status] ?? (int) $request->status;

        if ($status === ScheduleService::LIBUR) {
            $this->schedule->setLibur((int) $id);
        } elseif ($status === ScheduleService::DIGANTIKAN) {
            $request->validate(['id_instruktur_pengganti' => 'required']);
            $this->schedule->setPengganti((int) $id, (int) $request->id_instruktur_pengganti);
        } else {
            $this->schedule->setPengganti((int) $id, null);
        }

        return response()->json([
            'message' => 'Status Jadwal Harian berhasil diupdate.',
            'data'    => $this->present($this->sessions()->where('jadwal_harian.id_jadwal_harian', $id)->first()),
        ]);
    }
}
