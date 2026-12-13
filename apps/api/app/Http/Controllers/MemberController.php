<?php

namespace App\Http\Controllers;

use App\Enums\MemberStatus;
use App\Http\Requests\MemberRequest;
use App\Http\Resources\MemberResource;
use App\Http\Resources\PaketResource;
use App\Models\Member;
use App\Services\DepositService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MemberController extends Controller
{
    /**
     * Members, newest first; ?search= matches number, name, username,
     * email or phone.
     */
    public function index(Request $request)
    {
        $query = $this->search(Member::query(), $request, ['member_id', 'nama_member', 'username', 'email', 'telepon']);

        $page = $this->paginate($query->orderByDesc('id_member'), $request);

        return $this->page(MemberResource::collection($page->items()), $page);
    }

    public function show(Member $member)
    {
        return $this->ok(new MemberResource($member));
    }

    public function store(MemberRequest $request)
    {
        $now = Carbon::now();
        $next = (Member::withTrashed()->max('id_member') ?? 0) + 1;

        $member = Member::create([
            ...$request->safe()->except('password'),
            'member_id'            => $now->format('y.m') . '.' . $next,
            'password'             => Hash::make($request->validated('password')),
            'tanggal_daftar'       => $now,
            'status'               => MemberStatus::Inactive,
            'sisa_deposit_reguler' => 0,
        ]);

        return $this->ok(new MemberResource($member->refresh()), 'Member berhasil didaftarkan.', 201);
    }

    /**
     * A member's own profile with balance, masa aktif and usable packages.
     */
    public function profileMember(Request $request, $id, DepositService $deposits)
    {
        $this->abortUnlessSelf($request, $id);

        $member = Member::findOrFail((int) $id);
        $pakets = $deposits->usablePakets($member->id_member);

        return $this->ok([
            'nama_member'          => $member->nama_member,
            'alamat'               => $member->alamat,
            'tanggal_lahir'        => $member->tanggal_lahir?->toDateString(),
            'telepon'              => $member->telepon,
            'email'                => $member->email,
            'status'               => $member->status,
            'sisa_deposit_reguler' => $member->sisa_deposit_reguler,
            'masa_aktif'           => $member->masa_aktif?->toDateString(),
            // Usable packages, one per class (FR-DEP-03)
            'paket'                => PaketResource::collection($pakets),
            // Totals kept for older app versions, which show one package
            'sisa_deposit_paket'   => (int) $pakets->sum('jumlah_deposit_paket'),
            'nama_kelas'           => $pakets->map(fn ($p) => $p->kelas->nama_kelas)->implode(', ') ?: null,
        ], 'Data member');
    }

    public function update(MemberRequest $request, Member $member)
    {
        $data = $request->safe()->except('password');
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->validated('password'));
        }
        $member->update($data);

        return $this->ok(new MemberResource($member), 'Data member berhasil diupdate.');
    }

    public function destroy(Member $member)
    {
        $member->tokens()->delete();
        $member->delete();

        return $this->ok(null, 'Member berhasil dihapus.');
    }
}
