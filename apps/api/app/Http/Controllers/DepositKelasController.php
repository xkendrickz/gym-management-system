<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\DepositService;

class DepositKelasController extends Controller
{
    public function __construct(private DepositService $deposits)
    {
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_member'  => 'required|exists:member,id_member,deleted_at,NULL',
            'id_pegawai' => 'nullable|exists:pegawai,id_pegawai',
            'id_kelas'   => 'required|exists:kelas,id_kelas,deleted_at,NULL',
            'deposit'    => ['required', Rule::in(array_keys(config('gym.paket.sessions')))],
        ]);

        $result = $this->deposits->buyPaket(
            (int) $validated['id_member'],
            $this->cashierId($request),
            (int) $validated['id_kelas'],
            (int) $validated['deposit']
        );

        return response()->json([
            'message' => 'Deposit kelas berhasil disimpan.',
            'data'    => $result,
        ], 201);
    }

    public function show($id)
    {
        $data = DB::table('deposit_paket')
            ->join('member', 'deposit_paket.id_member', '=', 'member.id_member')
            ->join('pegawai', 'deposit_paket.id_pegawai', '=', 'pegawai.id_pegawai')
            ->join('kelas', 'deposit_paket.id_kelas', '=', 'kelas.id_kelas')
            ->select('deposit_paket.*', 'member.nama_member', 'member.member_id',
                'pegawai.nama_pegawai', 'kelas.nama_kelas')
            ->where('deposit_paket.id_deposit_paket', $id)
            ->first();

        if (!$data) {
            return response()->json(['message' => 'Data tidak ditemukan.'], 404);
        }

        return response()->json(['data' => $data]);
    }
}
