<?php

namespace App\Http\Controllers;

use App\Enums\StaffRole;
use App\Http\Requests\PegawaiRequest;
use App\Http\Resources\PegawaiResource;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PegawaiController extends Controller
{
    public function index(Request $request)
    {
        $query = Pegawai::orderBy('id_role')->orderBy('nama_pegawai');

        return $this->paginated(
            $this->search($query, $request, ['nama_pegawai', 'username']),
            $request,
            fn (Pegawai $p) => new PegawaiResource($p),
        );
    }

    public function store(PegawaiRequest $request)
    {
        $pegawai = Pegawai::create([
            ...$request->safe()->only(['id_role', 'nama_pegawai', 'tanggal_lahir', 'username']),
            'password' => Hash::make($request->validated('password')),
        ]);

        return $this->ok(new PegawaiResource($pegawai), 'Akun berhasil ditambahkan.', 201);
    }

    public function show(Pegawai $pegawai)
    {
        return $this->ok(new PegawaiResource($pegawai));
    }

    public function update(PegawaiRequest $request, Pegawai $pegawai)
    {
        $data = $request->safe()->only(['id_role', 'nama_pegawai', 'tanggal_lahir', 'username']);
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->validated('password'));
        }
        $pegawai->update($data);

        return $this->ok(new PegawaiResource($pegawai), 'Akun berhasil diupdate.');
    }

    public function destroy(Pegawai $pegawai)
    {
        $pegawai->tokens()->delete();
        $pegawai->delete();

        return $this->ok(null, 'Akun berhasil dihapus.');
    }

    /**
     * A staff member's own profile; an admin may read anyone's.
     */
    public function profilePegawai(Request $request, Pegawai $pegawai)
    {
        $user = $request->user();
        if (!$user instanceof Pegawai || ($user->id_role !== StaffRole::Admin && !$user->is($pegawai))) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke data ini.'], 403);
        }

        return $this->ok(new PegawaiResource($pegawai));
    }
}
