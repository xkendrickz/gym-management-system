<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\DepositService;

class DepositRegulerController extends Controller
{
    public function __construct(private DepositService $deposits)
    {
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_member'  => 'required|exists:member,id_member,deleted_at,NULL',
            'id_pegawai' => 'nullable|exists:pegawai,id_pegawai',
            'deposit'    => 'required|numeric|multiple_of:1|min:1|max:' . config('gym.input.max_amount'),
        ]);

        $result = $this->deposits->topUp(
            (int) $validated['id_member'],
            $this->cashierId($request),
            (float) $validated['deposit']
        );

        return response()->json([
            'message' => 'Deposit reguler berhasil disimpan.',
            'data'    => $result,
        ], 201);
    }

    public function show($id)
    {
        $data = DB::table('deposit_reguler')
            ->join('member', 'deposit_reguler.id_member', '=', 'member.id_member')
            ->join('pegawai', 'deposit_reguler.id_pegawai', '=', 'pegawai.id_pegawai')
            ->select('deposit_reguler.*', 'member.nama_member', 'member.member_id', 'pegawai.nama_pegawai')
            ->where('deposit_reguler.id_deposit_reguler', $id)
            ->first();

        if (!$data) {
            return response()->json(['message' => 'Data tidak ditemukan.'], 404);
        }

        // Balance before this top-up, for the receipt
        $data->sisa_deposit_sebelum = $data->total_deposit_reguler - $data->deposit - $data->bonus;

        return response()->json(['data' => $data]);
    }
}
