<?php

namespace App\Http\Controllers;

use App\Rules\UsernameAvailable;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Instruktur;

class InstrukturController extends Controller
{
    public function index()
    {
        $instruktur = Instruktur::orderByDesc('id_instruktur')->get();
        return response()->json([
            'success' => true,
            'message' => 'List Data Instruktur',
            'data'    => $instruktur,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_instruktur' => 'required|string|max:255',
            'tanggal_lahir'   => 'required|date|before:today|after:1900-01-01',
            'username'        => ['required', 'string', 'max:255', new UsernameAvailable()],
            'password'        => 'required|string|min:' . config('gym.auth.password_min'),
        ]);

        $instruktur = Instruktur::create([
            'nama_instruktur'  => $validated['nama_instruktur'],
            'tanggal_lahir'    => $validated['tanggal_lahir'],
            'username'         => $validated['username'],
            'password'         => Hash::make($validated['password']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Data Instruktur Berhasil Ditambahkan!',
            'data'    => $instruktur,
        ], 201);
    }

    public function show($id)
    {
        $instruktur = Instruktur::findOrFail($id);
        return response()->json([
            'success' => true,
            'message' => 'Data Instruktur Berhasil Ditampilkan!',
            'data'    => $instruktur,
        ]);
    }

    public function update(Request $request, $id)
    {
        $instruktur = Instruktur::findOrFail($id);

        $validated = $request->validate([
            'nama_instruktur' => 'required|string|max:255',
            'tanggal_lahir'   => 'required|date|before:today|after:1900-01-01',
            'username'        => ['required', 'string', 'max:255', new UsernameAvailable('instruktur', $id)],
            'password'        => 'nullable|string|min:' . config('gym.auth.password_min'),
        ]);

        $instruktur->nama_instruktur = $validated['nama_instruktur'];
        $instruktur->tanggal_lahir   = $validated['tanggal_lahir'];
        $instruktur->username        = $validated['username'];

        if (!empty($validated['password'])) {
            $instruktur->password = Hash::make($validated['password']);
        }

        $instruktur->save();

        return response()->json([
            'success' => true,
            'message' => 'Data Instruktur Berhasil Diubah!',
            'data'    => $instruktur,
        ]);
    }

    public function destroy($id)
    {
        $instruktur = Instruktur::findOrFail($id);

        if (DB::table('jadwal_umum')->where('id_instruktur', $id)->whereNull('deleted_at')->exists()) {
            return response()->json([
                'message' => 'Instruktur masih memiliki jadwal umum. Hapus atau pindahkan jadwalnya dulu.',
            ], 409);
        }

        // Deactivated: past sessions, leave and attendance keep their instructor
        $instruktur->tokens()->delete();
        $instruktur->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data Instruktur Berhasil Dihapus!',
        ]);
    }

    public function profileInstruktur(Request $request, $id)
    {
        $this->abortUnlessSelf($request, $id);

        $instruktur = Instruktur::findOrFail($id);

        return response()->json([
            'message' => 'Retrieve Instruktur Success',
            'data'    => [
                'nama_instruktur' => $instruktur->nama_instruktur,
                'tanggal_lahir'   => $instruktur->tanggal_lahir,
                // Minutes late this month, summed per session (BR-22)
                'waktu_terlambat' => (int) DB::table('presensi_instruktur')
                    ->join('jadwal_harian', 'jadwal_harian.id_jadwal_harian', '=', 'presensi_instruktur.id_jadwal_harian')
                    ->where('presensi_instruktur.id_instruktur', $instruktur->id_instruktur)
                    ->whereBetween('jadwal_harian.hari', [
                        Carbon::today()->startOfMonth()->toDateString(),
                        Carbon::today()->endOfMonth()->toDateString(),
                    ])
                    ->sum('presensi_instruktur.terlambat_menit'),
            ],
        ]);
    }
}