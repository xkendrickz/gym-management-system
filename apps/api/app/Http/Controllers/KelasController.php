<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KelasController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->search(Kelas::orderBy('nama_kelas'), $request, ['nama_kelas']);

        return $this->paginated($query, $request);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_kelas' => 'required|string|max:255',
            'tarif'      => 'required|numeric|multiple_of:1|min:0|max:' . config('gym.input.max_amount'),
        ]);

        $kelas = Kelas::create([
            'nama_kelas' => $request->nama_kelas,
            'tarif'      => $request->tarif,
        ]);

        return response()->json([
            'message' => 'Kelas berhasil ditambahkan.',
            'data'    => $kelas,
        ], 201);
    }

    public function show($id)
    {
        return $this->ok(Kelas::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $kelas = Kelas::findOrFail($id);

        $request->validate([
            'nama_kelas' => 'required|string|max:255',
            'tarif'      => 'required|numeric|multiple_of:1|min:0|max:' . config('gym.input.max_amount'),
        ]);

        $kelas->update([
            'nama_kelas' => $request->nama_kelas,
            'tarif'      => $request->tarif,
        ]);

        return response()->json([
            'message' => 'Kelas berhasil diupdate.',
            'data'    => $kelas,
        ]);
    }

    public function destroy($id)
    {
        $kelas = Kelas::findOrFail($id);

        if (DB::table('jadwal_umum')->where('id_kelas', $id)->whereNull('deleted_at')->exists()) {
            return response()->json([
                'message' => 'Kelas masih memiliki jadwal umum. Hapus jadwalnya dulu.',
            ], 409);
        }

        // Deactivated: packages, bookings and reports keep the class
        $kelas->delete();

        return $this->ok(null, 'Kelas berhasil dihapus.');
    }
}
