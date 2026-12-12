<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Aktivasi;
use Illuminate\Support\Facades\DB;
use App\Support\Struk;

class AktivasiController extends Controller
{
	/**
     * store
     *
     * @param Request $request
     * @return void
     */
    public function store(Request $request)
	{
		$request->validate([
			'id_member'  => 'required|exists:member,id_member',
			'id_pegawai' => 'nullable|exists:pegawai,id_pegawai',
		]);

		$idMember = $request->input('id_member');
		$idPegawai = $this->cashierId($request);
		$currentDateTime = date('Y-m-d H:i:s');
		$masaAktif = date('Y-m-d', strtotime('+1 year', strtotime($currentDateTime)));

		[$aktivasi] = Struk::insert('aktivasi', 'id_aktivasi', [
			'id_member' => $idMember,
			'id_pegawai' => $idPegawai,
			'tanggal_aktivasi' => $currentDateTime,
			'harga' => 3000000,
			'masa_aktif' => $masaAktif
		]);

		DB::table('member')->where('id_member', $idMember)->update(['status' => 1]);

		$response = [
			'status' => 201,
			'error' => false,
			'message' => 'Berhasil Transaksi Aktivasi',
			'data' => [
				'id_aktivasi' => $aktivasi
			]
		];

		return response()->json($response, 201);
	}

	public function show($id)
	{
		try {
			$aktivasi = Aktivasi::select('aktivasi.*', 'member.nama_member', 'member.member_id', 'pegawai.nama_pegawai', 'member.member_id')
				->join('member', 'aktivasi.id_member', '=', 'member.id_member')
				->join('pegawai', 'aktivasi.id_pegawai', '=', 'pegawai.id_pegawai')
				->findOrFail($id);
			return response()->json(['data' => $aktivasi], 200);
		} catch (\Throwable $th) {
			return response()->json(['message' => 'Aktivasi not found.'], 404);
		}
	}

}
