<?php

namespace App\Http\Controllers;

use App\Models\JadwalUmum;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JadwalUmumController extends Controller
{
    private const DAYS = 'monday,tuesday,wednesday,thursday,friday,saturday,sunday';

    /**
     * Weekly slots from Monday to Sunday, then by time.
     */
    public function index(Request $request)
    {
        $weekday = 'CASE jadwal_umum.hari';
        foreach (explode(',', self::DAYS) as $i => $day) {
            $weekday .= " WHEN '{$day}' THEN {$i}";
        }
        $weekday .= ' END';

        $data = DB::table('jadwal_umum')
            ->select('jadwal_umum.*', 'instruktur.nama_instruktur', 'kelas.nama_kelas', 'kelas.tarif')
            ->join('instruktur', 'jadwal_umum.id_instruktur', '=', 'instruktur.id_instruktur')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->whereNull('jadwal_umum.deleted_at')
            ->orderByRaw($weekday)
            ->orderBy('jadwal_umum.jam')
            ->orderBy('jadwal_umum.id_jadwal_umum');

        return $this->paginated($data, $request);
    }

    /**
     * The weekly schedule and class prices for guests of the app, without
     * logging in (Q-7). Only public facts: no ids of people, no bookings.
     */
    public function publik()
    {
        $order = array_flip(explode(',', self::DAYS));

        $data = DB::table('jadwal_umum')
            ->join('instruktur', 'jadwal_umum.id_instruktur', '=', 'instruktur.id_instruktur')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->whereNull('jadwal_umum.deleted_at')
            ->select('jadwal_umum.hari', 'jadwal_umum.jam', 'kelas.nama_kelas', 'kelas.tarif', 'instruktur.nama_instruktur')
            ->get()
            ->sortBy(fn ($row) => sprintf('%d %s', $order[$row->hari] ?? 9, $row->jam))
            ->values()
            ->map(function ($row) {
                $row->tarif = (float) $row->tarif;

                return $row;
            });

        return response()->json(['message' => 'Jadwal Umum', 'data' => $data]);
    }

    private function rules(): array
    {
        return [
            'hari'          => 'required|in:' . self::DAYS,
            'id_kelas'      => ['required', Rule::exists('kelas', 'id_kelas')->whereNull('deleted_at')],
            'id_instruktur' => ['required', Rule::exists('instruktur', 'id_instruktur')->whereNull('deleted_at')],
            'jam'           => 'required|date_format:H:i,H:i:s',
        ];
    }

    /**
     * An instructor cannot teach two weekly slots at the same day and time.
     */
    private function clashes(array $data, ?int $ignoreId = null): bool
    {
        return JadwalUmum::where('id_instruktur', $data['id_instruktur'])
            ->where('hari', $data['hari'])
            ->where('jam', $data['jam'])
            ->when($ignoreId, fn ($q) => $q->where('id_jadwal_umum', '!=', $ignoreId))
            ->exists();
    }

    private function normalise(array $data): array
    {
        $data['jam'] = Carbon::parse($data['jam'])->format('H:i:s');

        return $data;
    }

    private function clashResponse()
    {
        return response()->json([
            'message' => 'Instruktur sudah memiliki jadwal pada hari dan jam tersebut.',
            'errors'  => ['jam' => ['Instruktur sudah memiliki jadwal pada hari dan jam tersebut.']],
        ], 422);
    }

    public function store(Request $request)
    {
        $validated = $this->normalise($request->validate($this->rules()));

        if ($this->clashes($validated)) {
            return $this->clashResponse();
        }

        $jadwal = JadwalUmum::create($validated);

        return response()->json([
            'message' => 'Jadwal Umum berhasil ditambahkan.',
            'data'    => $jadwal,
        ], 201);
    }

    public function show($id)
    {
        $jadwal = DB::table('jadwal_umum')
            ->select('jadwal_umum.*', 'instruktur.nama_instruktur', 'kelas.nama_kelas')
            ->join('instruktur', 'jadwal_umum.id_instruktur', '=', 'instruktur.id_instruktur')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->where('jadwal_umum.id_jadwal_umum', $id)
            ->whereNull('jadwal_umum.deleted_at')
            ->first();

        if (!$jadwal) {
            return response()->json(['message' => 'Jadwal Umum tidak ditemukan.'], 404);
        }

        return $this->ok($jadwal);
    }

    /**
     * Change the day, time, class or instructor of a weekly slot. Sessions
     * already generated keep their date and time.
     */
    public function update(Request $request, $id)
    {
        $jadwal = JadwalUmum::findOrFail($id);

        $rules = $this->rules();
        $rules['id_kelas'][0] = 'sometimes';
        $rules['id_instruktur'][0] = 'sometimes';
        $validated = $this->normalise($request->validate($rules));
        $validated += ['id_kelas' => $jadwal->id_kelas, 'id_instruktur' => $jadwal->id_instruktur];

        if ($this->clashes($validated, (int) $id)) {
            return $this->clashResponse();
        }

        $jadwal->update($validated);

        return response()->json([
            'message' => 'Jadwal Umum berhasil diubah.',
            'data'    => $jadwal,
        ]);
    }

    /**
     * Remove a weekly slot. Its past sessions stay as history. Upcoming
     * sessions with bookings must be set Libur first, which refunds them;
     * upcoming sessions without bookings are removed with the slot.
     */
    public function destroy($id)
    {
        $jadwal = JadwalUmum::findOrFail($id);
        $today = Carbon::today()->toDateString();

        $booked = DB::table('jadwal_harian')
            ->join('booking_kelas', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->where('jadwal_harian.id_jadwal_umum', $id)
            ->where('jadwal_harian.hari', '>=', $today)
            ->where('booking_kelas.status', BookingService::KELAS_BOOKED)
            ->exists();

        if ($booked) {
            return response()->json([
                'message' => 'Jadwal ini masih punya kelas mendatang yang sudah dibooking. Liburkan kelas tersebut dulu agar deposit member dikembalikan.',
            ], 409);
        }

        DB::transaction(function () use ($jadwal, $id, $today) {
            $upcoming = DB::table('jadwal_harian')
                ->where('id_jadwal_umum', $id)
                ->where('hari', '>=', $today)
                ->whereNotExists(fn ($q) => $q->from('booking_kelas')->whereColumn('booking_kelas.id_jadwal_harian', 'jadwal_harian.id_jadwal_harian'))
                ->whereNotExists(fn ($q) => $q->from('izin')->whereColumn('izin.id_jadwal_harian', 'jadwal_harian.id_jadwal_harian'))
                ->whereNotExists(fn ($q) => $q->from('presensi_instruktur')->whereColumn('presensi_instruktur.id_jadwal_harian', 'jadwal_harian.id_jadwal_harian'))
                ->pluck('id_jadwal_harian');

            DB::table('jadwal_harian')->whereIn('id_jadwal_harian', $upcoming)->delete();
            $jadwal->delete();
        });

        return $this->ok(null, 'Jadwal Umum berhasil dihapus.');
    }
}
