<?php

namespace App\Http\Controllers;

use App\Models\Instruktur;
use App\Services\MembershipService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ResetController extends Controller
{
    /**
     * Active members whose membership has ended and who the next expiry
     * run will deactivate.
     */
    public function indexAktivasi()
    {
        $data = DB::table('member')
            ->where('status', 1)
            ->whereNotNull('masa_aktif')
            ->where('masa_aktif', '<', Carbon::today()->toDateString())
            ->select('id_member', 'member_id', 'nama_member', 'masa_aktif')
            ->orderBy('masa_aktif')
            ->get();

        return response()->json(['success' => true, 'data' => $data]);
    }

    /**
     * Packages that expired with sessions left. They are not usable any more;
     * the rows are kept as history.
     */
    public function indexDeposit()
    {
        $data = DB::table('deposit_paket')
            ->join('member', 'deposit_paket.id_member', '=', 'member.id_member')
            ->join('kelas', 'deposit_paket.id_kelas', '=', 'kelas.id_kelas')
            ->where('deposit_paket.jumlah_deposit_paket', '>', 0)
            ->where('deposit_paket.berlaku_sampai', '<', Carbon::today()->toDateString())
            ->select('member.nama_member', 'kelas.nama_kelas',
                'deposit_paket.jumlah_deposit_paket', 'deposit_paket.berlaku_sampai')
            ->orderByDesc('deposit_paket.berlaku_sampai')
            ->get();

        return response()->json(['success' => true, 'data' => $data]);
    }

    /**
     * Run the nightly expiry now (FR-EXP-01).
     */
    public function resetMember(MembershipService $membership)
    {
        $count = $membership->expire();

        return response()->json([
            'message' => "Member berhasil di-reset. {$count} member dinonaktifkan.",
            'data'    => ['dinonaktifkan' => $count],
        ]);
    }

    public function resetInstruktur()
    {
        Instruktur::query()->update(['waktu_terlambat' => 0]);

        return response()->json(['message' => 'Waktu terlambat instruktur berhasil di-reset.']);
    }
}
