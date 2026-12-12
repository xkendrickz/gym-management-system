<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Services\BookingService;

class PresensiGymController extends Controller
{
    public function index()
    {
        $data = DB::table('booking_gym')
            ->join('member', 'booking_gym.id_member', '=', 'member.id_member')
            ->select(
                'booking_gym.id_booking_gym',
                'member.nama_member',
                'booking_gym.tanggal',
                'booking_gym.slot_waktu',
                'booking_gym.status'
            )
            ->where('booking_gym.status', '!=', 2) // cancelled
            ->orderBy('booking_gym.tanggal', 'asc')
            ->get();

        return response()->json([
            'message' => 'Data Presensi Gym Berhasil Ditampilkan!',
            'data'    => $data,
        ]);
    }

    /**
     * The kasir checks a member in, on the booking date only.
     */
    public function update(Request $request, $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $booking = DB::table('booking_gym')->where('id_booking_gym', $id)->lockForUpdate()->first();

            if (!$booking) {
                return response()->json(['message' => 'Booking tidak ditemukan.'], 404);
            }
            if ((int) $booking->status === BookingService::GYM_ATTENDED) {
                return response()->json(['message' => 'Member sudah presensi untuk booking ini.'], 409);
            }
            if ((int) $booking->status === BookingService::GYM_CANCELLED) {
                return response()->json(['message' => 'Booking ini sudah dibatalkan.'], 400);
            }
            if (Carbon::parse($booking->tanggal)->toDateString() !== Carbon::today()->toDateString()) {
                return response()->json(['message' => 'Presensi hanya bisa dicatat pada tanggal booking.'], 400);
            }

            DB::table('booking_gym')->where('id_booking_gym', $id)->update(['status' => BookingService::GYM_ATTENDED]);

            $now      = Carbon::now();
            $no_struk = $now->format('y.m') . '.' . $id;

            $idPresensiGym = DB::table('presensi_gym')->insertGetId([
                'id_booking_gym' => $id,
                'no_struk'       => $no_struk,
                'tanggal'        => $now->format('Y-m-d H:i:s'),
                'id_pegawai'     => $this->cashierId($request),
            ], 'id_presensi_gym');

            return response()->json([
                'message' => 'Presensi Gym berhasil dicatat.',
                'data'    => [
                    'id_presensi_gym' => $idPresensiGym,
                    'no_struk'        => $no_struk,
                    'tanggal'         => $now->format('Y-m-d H:i:s'),
                ],
            ]);
        });
    }

    public function show($id)
    {
        $data = DB::table('presensi_gym')
            ->join('booking_gym', 'presensi_gym.id_booking_gym', '=', 'booking_gym.id_booking_gym')
            ->join('member', 'booking_gym.id_member', '=', 'member.id_member')
            ->select(
                'presensi_gym.tanggal',
                'presensi_gym.no_struk',
                'member.member_id',
                'member.nama_member',
                'booking_gym.slot_waktu'
            )
            ->where('presensi_gym.id_presensi_gym', $id)
            ->first();

        if (!$data) {
            return response()->json(['message' => 'Data tidak ditemukan.'], 404);
        }

        $data->tanggal = Carbon::parse($data->tanggal)->format('d/m/Y H:i');

        return response()->json(['data' => $data]);
    }
}