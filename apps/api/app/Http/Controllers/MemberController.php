<?php

namespace App\Http\Controllers;

use App\Enums\MemberStatus;
use App\Http\Requests\MemberRequest;
use App\Http\Resources\BookingGymResource;
use App\Http\Resources\BookingKelasResource;
use App\Http\Resources\MemberResource;
use App\Http\Resources\PaketResource;
use App\Models\Member;
use App\Services\BookingService;
use App\Services\DepositService;
use App\Support\Struk;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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

    /**
     * A member with their usable class packages.
     */
    public function show(Member $member, DepositService $deposits)
    {
        $member->setRelation('pakets', $deposits->usablePakets($member->id_member));

        return $this->ok(new MemberResource($member));
    }

    public function store(MemberRequest $request)
    {
        // The number comes from the row's own id, like receipts, so members
        // registered at the same moment never get the same one
        $member = DB::transaction(function () use ($request) {
            $member = Member::create([
                ...$request->safe()->except('password'),
                'member_id'            => 'tmp-' . Str::uuid(),
                'password'             => Hash::make($request->validated('password')),
                'tanggal_daftar'       => Carbon::now(),
                'status'               => MemberStatus::Inactive,
                'sisa_deposit_reguler' => 0,
            ]);
            $member->update(['member_id' => Struk::number($member->id_member)]);

            return $member;
        });

        return $this->ok(new MemberResource($member->refresh()), 'Member berhasil didaftarkan.', 201);
    }

    /**
     * A member's own profile with balance, masa aktif and usable packages.
     */
    public function profileMember(Request $request, DepositService $deposits)
    {
        $member = Member::findOrFail($this->memberId($request));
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
        ], 'Data member');
    }

    public function update(MemberRequest $request, Member $member)
    {
        $data = $request->safe()->except('password');
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->validated('password'));
        }
        $member->update($data);
        if (isset($data['password'])) {
            $this->revokeTokens($member, $request);
        }

        return $this->ok(new MemberResource($member), 'Data member berhasil diupdate.');
    }

    /**
     * A member's bookings from today on, for the kasir (FR-BKG-05).
     */
    public function booking(Member $member, BookingService $bookings)
    {
        return $this->ok([
            'gym'   => BookingGymResource::collection($bookings->upcomingGym($member->id_member)),
            'kelas' => BookingKelasResource::collection($bookings->upcomingKelas($member->id_member)),
        ]);
    }

    /**
     * Deactivate a member. Bookings that haven't started are cancelled and
     * refunded first, so their places open up for others.
     */
    public function destroy(Member $member, BookingService $bookings)
    {
        DB::transaction(function () use ($member, $bookings) {
            $bookings->cancelUpcoming(Member::lockForUpdate()->findOrFail($member->id_member));
            $member->tokens()->delete();
            $member->delete();
        }, 3);

        return $this->ok(null, 'Member berhasil dihapus.');
    }
}
