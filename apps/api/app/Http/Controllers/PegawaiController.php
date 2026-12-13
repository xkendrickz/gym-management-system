<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Rules\UsernameAvailable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PegawaiController extends Controller
{
    public function index(Request $request)
    {
        $query = Pegawai::select('id_pegawai', 'id_role', 'nama_pegawai', 'tanggal_lahir', 'username')
            ->orderBy('id_role')
            ->orderBy('nama_pegawai');

        return $this->paginated($this->search($query, $request, ['nama_pegawai', 'username']), $request);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_pegawai'  => 'required|string|max:255',
            'tanggal_lahir' => 'nullable|date|before:today|after:1900-01-01',
            'username'      => ['required', 'string', 'max:255', new UsernameAvailable],
            'password'      => 'required|string|min:' . config('gym.auth.password_min'),
            'id_role'       => 'required|in:1,2,3',
        ]);

        $pegawai = Pegawai::create([
            'id_role'       => $request->id_role,
            'nama_pegawai'  => $request->nama_pegawai,
            'tanggal_lahir' => $request->tanggal_lahir,
            'username'      => $request->username,
            'password'      => Hash::make($request->password),
        ]);

        return response()->json([
            'message' => 'Akun berhasil ditambahkan.',
            'data'    => $pegawai,
        ], 201);
    }

    public function show($id)
    {
        $pegawai = Pegawai::select('id_pegawai', 'id_role', 'nama_pegawai', 'tanggal_lahir', 'username')
            ->findOrFail($id);

        return $this->ok($pegawai);
    }

    public function update(Request $request, $id)
    {
        $pegawai = Pegawai::findOrFail($id);

        $request->validate([
            'nama_pegawai'  => 'required|string|max:255',
            'tanggal_lahir' => 'nullable|date|before:today|after:1900-01-01',
            'username'      => ['required', 'string', 'max:255', new UsernameAvailable('pegawai', $id)],
            'password'      => 'nullable|string|min:' . config('gym.auth.password_min'),
            'id_role'       => 'required|in:1,2,3',
        ]);

        $data = [
            'id_role'       => $request->id_role,
            'nama_pegawai'  => $request->nama_pegawai,
            'tanggal_lahir' => $request->tanggal_lahir,
            'username'      => $request->username,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $pegawai->update($data);

        return response()->json([
            'message' => 'Akun berhasil diupdate.',
            'data'    => $pegawai,
        ]);
    }

    public function destroy($id)
    {
        $pegawai = Pegawai::findOrFail($id);
        $pegawai->tokens()->delete();
        $pegawai->delete();

        return $this->ok(null, 'Akun berhasil dihapus.');
    }

    /**
     * A staff member's own profile; an admin may read anyone's.
     */
    public function profilePegawai(Request $request, $id)
    {
        $user = $request->user();
        if ((int) $user->id_role !== 1 && (int) $user->id_pegawai !== (int) $id) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke data ini.'], 403);
        }

        $pegawai = Pegawai::select('id_pegawai', 'id_role', 'nama_pegawai', 'tanggal_lahir', 'username')
            ->findOrFail($id);

        return $this->ok($pegawai);
    }
}
