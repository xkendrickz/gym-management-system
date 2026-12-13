<?php

namespace App\Http\Controllers;

use App\Models\Aktivasi;
use App\Services\MembershipService;
use Illuminate\Http\Request;

class AktivasiController extends Controller
{
    public function __construct(private MembershipService $membership) {}

    /**
     * Pay for a year of membership. A renewal before masa_aktif ends extends
     * it instead of restarting the year from today.
     */
    public function store(Request $request)
    {
        $request->validate([
            'id_member'  => 'required|exists:member,id_member,deleted_at,NULL',
            'id_pegawai' => 'nullable|exists:pegawai,id_pegawai',
        ]);

        $result = $this->membership->activate((int) $request->input('id_member'), $this->cashierId($request));

        return response()->json([
            'message' => 'Berhasil Transaksi Aktivasi',
            'data'    => $result,
        ], 201);
    }

    public function show($id)
    {
        $aktivasi = Aktivasi::select('aktivasi.*', 'member.nama_member', 'member.member_id', 'pegawai.nama_pegawai')
            ->join('member', 'aktivasi.id_member', '=', 'member.id_member')
            ->join('pegawai', 'aktivasi.id_pegawai', '=', 'pegawai.id_pegawai')
            ->find($id);

        if (!$aktivasi) {
            return response()->json(['message' => 'Aktivasi tidak ditemukan.'], 404);
        }

        return $this->ok($aktivasi);
    }
}
