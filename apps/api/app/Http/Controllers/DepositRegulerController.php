<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransaksiRequest;
use App\Http\Resources\DepositRegulerResource;
use App\Models\DepositReguler;
use App\Services\DepositService;

class DepositRegulerController extends Controller
{
    public function __construct(private DepositService $deposits) {}

    public function store(TransaksiRequest $request)
    {
        $deposit = $this->deposits->topUp(
            (int) $request->validated('id_member'),
            $this->cashierId($request),
            (float) $request->validated('deposit')
        );

        return $this->ok(new DepositRegulerResource($deposit->load('member', 'pegawai')), 'Deposit reguler berhasil disimpan.', 201);
    }

    public function show(DepositReguler $depositReguler)
    {
        return $this->ok(new DepositRegulerResource($depositReguler->load('member', 'pegawai')));
    }
}
