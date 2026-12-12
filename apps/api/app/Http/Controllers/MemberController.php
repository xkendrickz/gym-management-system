<?php

namespace App\Http\Controllers;

use App\Rules\EmailAvailable;
use App\Rules\UsernameAvailable;
use App\Services\DepositService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\Member;
use Carbon\Carbon;

class MemberController extends Controller
{
    /**
     * Members, newest first; ?search= matches number, name, username,
     * email or phone.
     */
    public function index(Request $request)
    {
        $query = $this->search(Member::query(), $request, ['member_id', 'nama_member', 'username', 'email', 'telepon']);

        return $this->paginated($query->orderByDesc('id_member'), $request);
    }

    public function show($id)
    {
        $member = Member::findOrFail($id);
        return $this->ok($member);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_member'   => 'required|string|max:255',
            'alamat'        => 'required|string',
            'tanggal_lahir' => 'required|date|before:today|after:1900-01-01',
            'telepon'       => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 -]{5,19}$/'],
            'email'         => ['required', 'email', 'max:255', new EmailAvailable()],
            'username'      => ['required', 'string', 'max:255', new UsernameAvailable()],
            'password'      => 'required|string|min:' . config('gym.auth.password_min'),
        ]);

        $now         = Carbon::now();
        $latestId    = Member::max('id_member') ?? 0;
        $memberId    = $now->format('y') . '.' . $now->format('m') . '.' . ($latestId + 1);

        $member = Member::create([
            'member_id'            => $memberId,
            'nama_member'          => $validated['nama_member'],
            'alamat'               => $validated['alamat'],
            'tanggal_lahir'        => $validated['tanggal_lahir'],
            'telepon'              => $validated['telepon'],
            'email'                => $validated['email'],
            'username'             => $validated['username'],
            'password'             => Hash::make($validated['password']),
            'tanggal_daftar'       => $now,
            'status'               => 0,
            'sisa_deposit_reguler' => 0,
        ]);

        return response()->json([
            'message' => 'Member berhasil didaftarkan.',
            'data'    => $member,
        ], 201);
    }

    public function profileMember(Request $request, $id, DepositService $deposits)
    {
        $this->abortUnlessSelf($request, $id);

        $member = Member::findOrFail($id);
        $pakets = $deposits->usablePakets((int) $member->id_member);

        $data = [
            'nama_member'          => $member->nama_member,
            'alamat'               => $member->alamat,
            'tanggal_lahir'        => $member->tanggal_lahir,
            'telepon'              => $member->telepon,
            'email'                => $member->email,
            'status'               => (int) $member->status,
            'sisa_deposit_reguler' => $member->sisa_deposit_reguler,
            'masa_aktif'           => $member->masa_aktif,
            // Usable packages, one per class (FR-DEP-03)
            'paket'                => $pakets,
            // Totals kept for older app versions, which show one package
            'sisa_deposit_paket'   => (int) $pakets->sum('jumlah_deposit_paket'),
            'nama_kelas'           => $pakets->pluck('nama_kelas')->implode(', ') ?: null,
        ];

        return response()->json([
            'message' => 'Data member',
            'data'    => $data,
        ]);
    }

    public function update(Request $request, $id)
    {
        $member = Member::findOrFail($id);

        $validated = $request->validate([
            'nama_member'   => 'required|string|max:255',
            'alamat'        => 'required|string',
            'tanggal_lahir' => 'required|date|before:today|after:1900-01-01',
            'telepon'       => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 -]{5,19}$/'],
            'email'         => ['required', 'email', 'max:255', new EmailAvailable($member->id_member)],
            'username'      => ['sometimes', 'required', 'string', 'max:255', new UsernameAvailable('member', $member->id_member)],
            'password'      => 'nullable|string|min:' . config('gym.auth.password_min'),
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $member->update($validated);

        return response()->json([
            'message' => 'Data member berhasil diupdate.',
            'data'    => $member->fresh(),
        ]);
    }

    public function destroy($id)
    {
        $member = Member::findOrFail($id);
        $member->tokens()->delete();
        $member->delete();

        return $this->ok(null, 'Member berhasil dihapus.');
    }
}
