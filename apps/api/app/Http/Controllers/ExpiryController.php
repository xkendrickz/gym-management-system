<?php

namespace App\Http\Controllers;

use App\Services\MembershipService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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

        $member = DB::table('member')
            ->whereNull('deleted_at')
            ->whereNotNull('masa_aktif')
            ->whereBetween('masa_aktif', [$since, $until])
            ->select('id_member', 'member_id', 'nama_member', 'telepon', 'masa_aktif', 'status')
            ->orderBy('masa_aktif')
            ->get()
            ->map(function ($row) use ($today) {
                $row->status = (int) $row->status;
                $row->sudah_berakhir = Carbon::parse($row->masa_aktif)->lt($today);

                return $row;
            });

        $paket = DB::table('deposit_paket')
            ->join('member', 'deposit_paket.id_member', '=', 'member.id_member')
            ->join('kelas', 'deposit_paket.id_kelas', '=', 'kelas.id_kelas')
            ->whereNull('member.deleted_at')
            ->where('deposit_paket.jumlah_deposit_paket', '>', 0)
            ->whereBetween('deposit_paket.berlaku_sampai', [$since, $until])
            ->whereNotExists(fn ($q) => $q->from('deposit_paket as newer')
                ->whereColumn('newer.id_member', 'deposit_paket.id_member')
                ->whereColumn('newer.id_kelas', 'deposit_paket.id_kelas')
                ->whereColumn('newer.berlaku_sampai', '>', 'deposit_paket.berlaku_sampai'))
            ->select('deposit_paket.id_deposit_paket', 'member.member_id', 'member.nama_member', 'member.telepon',
                'kelas.nama_kelas', 'deposit_paket.jumlah_deposit_paket', 'deposit_paket.berlaku_sampai')
            ->orderBy('deposit_paket.berlaku_sampai')
            ->get()
            ->map(function ($row) use ($today) {
                $row->jumlah_deposit_paket = (int) $row->jumlah_deposit_paket;
                $row->sudah_berakhir = Carbon::parse($row->berlaku_sampai)->lt($today);

                return $row;
            });

        return response()->json([
            'message' => 'Masa aktif dan paket yang akan atau sudah berakhir',
            'data'    => ['member' => $member, 'paket' => $paket],
        ]);
    }

    /**
     * Run the nightly expiry now (FR-EXP-01), for when the scheduler is not
     * running yet.
     */
    public function expireNow(MembershipService $membership)
    {
        $count = $membership->expire();

        return response()->json([
            'message' => "{$count} member dinonaktifkan.",
            'data'    => ['dinonaktifkan' => $count],
        ]);
    }
}
