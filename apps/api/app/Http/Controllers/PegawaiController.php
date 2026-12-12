<?php
namespace App\Http\Controllers;

use App\Rules\UsernameAvailable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\Pegawai;

class PegawaiController extends Controller
{
    public function index()
    {
        $data = Pegawai::select('id_pegawai', 'id_role', 'nama_pegawai', 'tanggal_lahir', 'username')
            ->orderBy('id_role')
            ->orderBy('nama_pegawai')
            ->get();
        return response()->json(['data' => $data]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_pegawai'  => 'required|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'username'      => ['required', 'string', 'max:255', new UsernameAvailable()],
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
        return response()->json(['data' => $pegawai]);
    }

    public function update(Request $request, $id)
    {
        $pegawai = Pegawai::findOrFail($id);

        $request->validate([
            'nama_pegawai'  => 'required|string|max:255',
            'tanggal_lahir' => 'nullable|date',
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
        return response()->json(['message' => 'Akun berhasil dihapus.']);
    }

    public function profilePegawai($id)
    {
        $pegawai = Pegawai::select('id_pegawai', 'id_role', 'nama_pegawai', 'tanggal_lahir', 'username')
            ->findOrFail($id);
        return response()->json(['data' => $pegawai]);
    }
}