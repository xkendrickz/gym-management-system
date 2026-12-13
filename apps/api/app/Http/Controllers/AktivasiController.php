<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransaksiRequest;
use App\Http\Resources\AktivasiResource;
use App\Models\Aktivasi;
use App\Services\MembershipService;

class AktivasiController extends Controller
{
    public function __construct(private MembershipService $membership) {}

    /**
     * Pay for a year of membership. A renewal before masa_aktif ends extends
     * it instead of restarting the year from today.
     */
    public function store(TransaksiRequest $request)
    {
        $aktivasi = $this->membership->activate((int) $request->validated('id_member'), $this->cashierId($request));

        return $this->ok(new AktivasiResource($aktivasi->load('member', 'pegawai')), 'Berhasil Transaksi Aktivasi', 201);
    }

    public function show(Aktivasi $aktivasi)
    {
        return $this->ok(new AktivasiResource($aktivasi->load('member', 'pegawai')));
    }
}
