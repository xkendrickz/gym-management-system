<?php

namespace App\Http\Controllers;

use App\Enums\ClassBookingStatus;
use App\Http\Requests\JadwalUmumRequest;
use App\Http\Resources\JadwalUmumResource;
use App\Models\JadwalHarian;
use App\Models\JadwalUmum;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JadwalUmumController extends Controller
{
    /**
     * Weekly slots from Monday to Sunday, then by time.
     */
    public function index(Request $request)
    {
        $weekday = 'CASE jadwal_umum.hari';
        foreach (JadwalUmum::DAYS as $i => $day) {
            $weekday .= " WHEN '{$day}' THEN {$i}";
        }

        $query = JadwalUmum::with('kelas', 'instruktur')
            ->orderByRaw($weekday . ' END')
            ->orderBy('jam')
            ->orderBy('id_jadwal_umum');

        $page = $this->paginate($query, $request);

        return $this->page(JadwalUmumResource::collection($page->items()), $page);
    }

    /**
     * The weekly schedule and class prices for guests of the app, without
     * logging in (Q-7). Only public facts: no ids of people, no bookings.
     */
    public function publik()
    {
        $order = array_flip(JadwalUmum::DAYS);

        /** @var Collection<int, JadwalUmum> $slots */
        $slots = JadwalUmum::with('kelas', 'instruktur')->get();

        $data = $slots
            ->sortBy(fn (JadwalUmum $slot) => sprintf('%d %s', $order[$slot->hari] ?? 9, $slot->jam))
            ->values()
            ->map(fn (JadwalUmum $slot) => [
                'hari'            => $slot->hari,
                'jam'             => $slot->jam,
                'nama_kelas'      => $slot->kelas->nama_kelas,
                'tarif'           => $slot->kelas->tarif,
                'nama_instruktur' => $slot->instruktur->nama_instruktur,
            ]);

        return $this->ok($data, 'Jadwal Umum');
    }

    /**
     * An instructor cannot teach two weekly slots at the same day and time.
     */
    private function clashes(array $slot, ?int $ignoreId = null): bool
    {
        return JadwalUmum::where('id_instruktur', $slot['id_instruktur'])
            ->where('hari', $slot['hari'])
            ->where('jam', $slot['jam'])
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    private function clashResponse()
    {
        return response()->json([
            'message' => 'Instruktur sudah memiliki jadwal pada hari dan jam tersebut.',
            'errors'  => ['jam' => ['Instruktur sudah memiliki jadwal pada hari dan jam tersebut.']],
        ], 422);
    }

    public function store(JadwalUmumRequest $request)
    {
        $slot = $request->slot();
        if ($this->clashes($slot)) {
            return $this->clashResponse();
        }

        $jadwal = JadwalUmum::create($slot)->load('kelas', 'instruktur');

        return $this->ok(new JadwalUmumResource($jadwal), 'Jadwal Umum berhasil ditambahkan.', 201);
    }

    public function show(JadwalUmum $jadwalUmum)
    {
        return $this->ok(new JadwalUmumResource($jadwalUmum->load('kelas', 'instruktur')));
    }

    /**
     * Change the day, time, class or instructor of a weekly slot. Sessions
     * already generated keep their date and time.
     */
    public function update(JadwalUmumRequest $request, JadwalUmum $jadwalUmum)
    {
        $slot = $request->slot() + ['id_kelas' => $jadwalUmum->id_kelas, 'id_instruktur' => $jadwalUmum->id_instruktur];
        if ($this->clashes($slot, $jadwalUmum->id_jadwal_umum)) {
            return $this->clashResponse();
        }

        $jadwalUmum->update($slot);

        return $this->ok(new JadwalUmumResource($jadwalUmum->load('kelas', 'instruktur')), 'Jadwal Umum berhasil diubah.');
    }

    /**
     * Remove a weekly slot. Its past sessions stay as history. Upcoming
     * sessions with bookings must be set Libur first, which refunds them;
     * upcoming sessions without bookings are removed with the slot.
     */
    public function destroy(JadwalUmum $jadwalUmum)
    {
        $today = Carbon::today()->toDateString();
        $upcoming = fn () => $jadwalUmum->sessions()->where('hari', '>=', $today);

        $booked = $upcoming()->whereHas('bookings', fn ($q) => $q->where('status', ClassBookingStatus::Booked))->exists();
        if ($booked) {
            return response()->json([
                'message' => 'Jadwal ini masih punya kelas mendatang yang sudah dibooking. Liburkan kelas tersebut dulu agar deposit member dikembalikan.',
            ], 409);
        }

        DB::transaction(function () use ($jadwalUmum, $upcoming) {
            // Sessions with any history (bookings, leave, attendance) stay
            $upcoming()
                ->whereDoesntHave('bookings')
                ->whereDoesntHave('izin')
                ->whereDoesntHave('presensiInstruktur')
                ->get()
                ->each(fn (JadwalHarian $session) => $session->delete());
            $jadwalUmum->delete();
        });

        return $this->ok(null, 'Jadwal Umum berhasil dihapus.');
    }
}
