<?php

namespace App\Http\Controllers;

use App\Http\Requests\KelasRequest;
use App\Http\Resources\KelasResource;
use App\Models\DepositKelas;
use App\Models\Kelas;
use Illuminate\Http\Request;

class KelasController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->search(Kelas::orderBy('nama_kelas'), $request, ['nama_kelas']);

        $page = $this->paginate($query, $request);

        return $this->page(KelasResource::collection($page->items()), $page);
    }

    public function store(KelasRequest $request)
    {
        $kelas = Kelas::create($request->validated());

        return $this->ok(new KelasResource($kelas), 'Kelas berhasil ditambahkan.', 201);
    }

    public function show(Kelas $kelas)
    {
        return $this->ok(new KelasResource($kelas));
    }

    public function update(KelasRequest $request, Kelas $kelas)
    {
        $kelas->update($request->validated());

        return $this->ok(new KelasResource($kelas), 'Kelas berhasil diupdate.');
    }

    public function destroy(Kelas $kelas)
    {
        if ($kelas->jadwalUmum()->exists()) {
            return response()->json([
                'message' => 'Kelas masih memiliki jadwal umum. Hapus jadwalnya dulu.',
            ], 409);
        }

        if (DepositKelas::usable()->where('id_kelas', $kelas->id_kelas)->whereHas('member', fn ($q) => $q->whereNull('deleted_at'))->exists()) {
            return response()->json([
                'message' => 'Masih ada member dengan paket aktif untuk kelas ini. Hapus setelah paketnya habis atau berakhir.',
            ], 409);
        }

        // Deactivated: packages, bookings and reports keep the class
        $kelas->delete();

        return $this->ok(null, 'Kelas berhasil dihapus.');
    }
}
