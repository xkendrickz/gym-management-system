<?php

namespace App\Http\Controllers;

use App\Enums\StaffRole;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\PegawaiRequest;
use App\Http\Resources\PegawaiResource;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PegawaiController extends Controller
{
    public function index(Request $request)
    {
        $query = Pegawai::orderBy('id_role')->orderBy('nama_pegawai');

        $page = $this->paginate($this->search($query, $request, ['nama_pegawai', 'username']), $request);

        return $this->page(PegawaiResource::collection($page->items()), $page);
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
        DB::transaction(function () use ($pegawai, $data, $request) {
            if ((int) $data['id_role'] !== StaffRole::Admin->value) {
                $this->assertNotLastAdmin($pegawai);
            }
            $pegawai->update($data);
            if (isset($data['password'])) {
                $this->revokeTokens($pegawai, $request);
            }
        });

        return $this->ok(new PegawaiResource($pegawai), 'Akun berhasil diupdate.');
    }

    public function destroy(Pegawai $pegawai)
    {
        DB::transaction(function () use ($pegawai) {
            $this->assertNotLastAdmin($pegawai);
            $pegawai->tokens()->delete();
            $pegawai->delete();
        });

        return $this->ok(null, 'Akun berhasil dihapus.');
    }

    /**
     * Only an admin can manage accounts, so one must always be left. The
     * admins are locked, so two requests cannot each remove the other. Call
     * inside a transaction.
     */
    private function assertNotLastAdmin(Pegawai $pegawai): void
    {
        $admins = Pegawai::where('id_role', StaffRole::Admin)->lockForUpdate()->pluck('id_pegawai');
        if ($admins->count() === 1 && $admins->contains($pegawai->id_pegawai)) {
            throw new BusinessRuleException('Admin terakhir tidak bisa dihapus atau diganti perannya. Tambahkan admin lain dulu.', 409);
        }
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
