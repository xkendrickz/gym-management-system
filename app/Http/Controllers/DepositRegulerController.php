<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\DepositReguler;
use App\Models\Member;
use App\Support\Struk;
use Carbon\Carbon;

class DepositRegulerController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_member'  => 'required|exists:member,id_member',
            'id_pegawai' => 'nullable|exists:pegawai,id_pegawai',
            'deposit'    => 'required|numeric|min:1',
        ]);

        $member        = Member::findOrFail($validated['id_member']);
        $sisaDeposit   = $member->sisa_deposit_reguler;
        $deposit       = $validated['deposit'];

        $bonus = 0;
        if ($sisaDeposit >= 500000 && $deposit >= 3000000) {
            $bonus = floor($deposit / 3000000) * 300000;
        }

        $totalDepositBaru = $sisaDeposit + $deposit + $bonus;

        $id = DB::transaction(function () use ($request, $validated, $member, $deposit, $bonus, $totalDepositBaru) {
            [$id] = Struk::insert('deposit_reguler', 'id_deposit_reguler', [
                'id_member'             => $validated['id_member'],
                'id_pegawai'            => $this->cashierId($request),
                'tanggal'               => Carbon::now()->toDateString(),
                'deposit'               => $deposit,
                'bonus'                 => $bonus,
                'total_deposit_reguler' => $totalDepositBaru,
            ]);

            $member->timestamps = false;
            $member->sisa_deposit_reguler = $totalDepositBaru;
            $member->save();

            return $id;
        });

        return response()->json([
            'message' => 'Deposit reguler berhasil disimpan.',
            'data'    => ['id_deposit_reguler' => $id],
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
