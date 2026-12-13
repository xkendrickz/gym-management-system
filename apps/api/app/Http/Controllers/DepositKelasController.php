<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransaksiRequest;
use App\Http\Resources\DepositKelasResource;
use App\Models\DepositKelas;
use App\Services\DepositService;

class DepositKelasController extends Controller
{
    public function __construct(private DepositService $deposits) {}

    public function store(TransaksiRequest $request)
    {
        $paket = $this->deposits->buyPaket(
            (int) $request->validated('id_member'),
            $this->cashierId($request),
            (int) $request->validated('id_kelas'),
            (int) $request->validated('deposit')
        );

        return $this->ok(new DepositKelasResource($paket->load('member', 'pegawai', 'kelas')), 'Deposit kelas berhasil disimpan.', 201);
    }

    public function show(DepositKelas $depositKela)
    {
        return $this->ok(new DepositKelasResource($depositKela->load('member', 'pegawai', 'kelas')));
    }
}
