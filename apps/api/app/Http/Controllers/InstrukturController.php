<?php

namespace App\Http\Controllers;

use App\Http\Requests\InstrukturRequest;
use App\Http\Resources\InstrukturResource;
use App\Models\Instruktur;
use App\Models\JadwalHarian;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class InstrukturController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->search(Instruktur::orderBy('nama_instruktur'), $request, ['nama_instruktur', 'username']);

        $page = $this->paginate($query, $request);

        return $this->page(InstrukturResource::collection($page->items()), $page, 'List Data Instruktur');
    }

    public function store(InstrukturRequest $request)
    {
        $instruktur = Instruktur::create([
            ...$request->safe()->only(['nama_instruktur', 'tanggal_lahir', 'username']),
            'password' => Hash::make($request->validated('password')),
        ]);

        return $this->ok(new InstrukturResource($instruktur), 'Data Instruktur Berhasil Ditambahkan!', 201);
    }

    public function show(Instruktur $instruktur)
    {
        return $this->ok(new InstrukturResource($instruktur), 'Data Instruktur Berhasil Ditampilkan!');
    }

    public function update(InstrukturRequest $request, Instruktur $instruktur)
    {
        $instruktur->fill($request->safe()->only(['nama_instruktur', 'tanggal_lahir', 'username']));
        if ($request->filled('password')) {
            $instruktur->password = Hash::make($request->validated('password'));
        }
        $instruktur->save();
        if ($request->filled('password')) {
            $this->revokeTokens($instruktur, $request);
        }

        return $this->ok(new InstrukturResource($instruktur), 'Data Instruktur Berhasil Diubah!');
    }

    public function destroy(Instruktur $instruktur)
    {
        if ($instruktur->jadwalUmum()->exists()) {
            return response()->json([
                'message' => 'Instruktur masih memiliki jadwal umum. Hapus atau pindahkan jadwalnya dulu.',
            ], 409);
        }

        // Their own sessions and those they substitute, until attendance is recorded
        $teaches = JadwalHarian::taughtBy($instruktur->id_instruktur)
            ->takingPlace()
            ->where('hari', '>=', Carbon::today()->toDateString())
            ->whereDoesntHave('presensiInstruktur')
            ->exists();
        if ($teaches) {
            return response()->json([
                'message' => 'Instruktur masih mengajar kelas mendatang. Ganti instrukturnya atau liburkan kelasnya dulu.',
            ], 409);
        }

        // Deactivated: past sessions, leave and attendance keep their instructor
        $instruktur->tokens()->delete();
        $instruktur->delete();

        return $this->ok(null, 'Data Instruktur Berhasil Dihapus!');
    }

    public function profileInstruktur(Request $request)
    {
        $instruktur = Instruktur::findOrFail($this->instrukturId($request));
        $month = [Carbon::today()->startOfMonth()->toDateString(), Carbon::today()->endOfMonth()->toDateString()];

        return $this->ok([
            'nama_instruktur' => $instruktur->nama_instruktur,
            'tanggal_lahir'   => $instruktur->tanggal_lahir?->toDateString(),
            // Minutes late this month, summed per session (BR-22)
            'waktu_terlambat' => (int) $instruktur->presensi()
                ->whereHas('jadwalHarian', fn ($q) => $q->whereBetween('hari', $month))
                ->sum('terlambat_menit'),
        ], 'Data instruktur');
    }
}
