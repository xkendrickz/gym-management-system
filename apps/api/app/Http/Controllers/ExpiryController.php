<?php

namespace App\Http\Controllers;

use App\Models\DepositKelas;
use App\Models\Member;
use App\Services\MembershipService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Memberships and class packages that run out (FR-EXP).
 */
class ExpiryController extends Controller
{
    /**
     * Memberships and packages that end within ?days= days (default 7), or
     * ended in the last gym.expiring.lookback_days days, so the kasir can
     * offer a renewal (FR-EXP-02). A member who already renewed, or bought a
     * newer package for the class, is not listed.
     */
    public function expiring(Request $request)
    {
        $request->validate(['days' => 'nullable|integer|min:0|max:90']);

        $today = Carbon::today();
        $until = $today->copy()->addDays((int) $request->query('days', config('gym.expiring.days')))->toDateString();
        $since = $today->copy()->subDays((int) config('gym.expiring.lookback_days'))->toDateString();

        $member = Member::whereBetween('masa_aktif', [$since, $until])
            ->orderBy('masa_aktif')
            ->get()
            ->map(fn (Member $m) => [
                'id_member'      => $m->id_member,
                'member_id'      => $m->member_id,
                'nama_member'    => $m->nama_member,
                'telepon'        => $m->telepon,
                'masa_aktif'     => $m->masa_aktif->toDateString(),
                'status'         => $m->status,
                'sudah_berakhir' => $m->masa_aktif->lt($today),
            ]);

        $paket = DepositKelas::with('member', 'kelas')
            ->whereHas('member')
            ->whereNull('dibatalkan_pada')
            ->where('jumlah_deposit_paket', '>', 0)
            ->whereBetween('berlaku_sampai', [$since, $until])
            // Not when the member bought a newer package for the class
            ->whereNotExists(fn ($q) => $q->from('deposit_paket as newer')
                ->whereColumn('newer.id_member', 'deposit_paket.id_member')
                ->whereColumn('newer.id_kelas', 'deposit_paket.id_kelas')
                ->whereNull('newer.dibatalkan_pada')
                ->whereColumn('newer.berlaku_sampai', '>', 'deposit_paket.berlaku_sampai'))
            ->orderBy('berlaku_sampai')
            ->get()
            ->map(fn (DepositKelas $p) => [
                'id_deposit_paket'     => $p->id_deposit_paket,
                'id_member'            => $p->id_member,
                'member_id'            => $p->member->member_id,
                'nama_member'          => $p->member->nama_member,
                'telepon'              => $p->member->telepon,
                'nama_kelas'           => $p->kelas->nama_kelas,
                'jumlah_deposit_paket' => $p->jumlah_deposit_paket,
                'berlaku_sampai'       => $p->berlaku_sampai->toDateString(),
                'sudah_berakhir'       => $p->berlaku_sampai->lt($today),
            ]);

        return $this->ok(['member' => $member, 'paket' => $paket], 'Masa aktif dan paket yang akan atau sudah berakhir');
    }

    /**
     * Run the nightly expiry now (FR-EXP-01), for when the scheduler is not
     * running yet.
     */
    public function expireNow(MembershipService $membership)
    {
        $count = $membership->expire();

        return $this->ok(['dinonaktifkan' => $count], "{$count} member dinonaktifkan.");
    }
}
