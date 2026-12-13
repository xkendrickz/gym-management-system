<?php

namespace App\Http\Controllers;

use App\Services\AttendanceService;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PresensiGymController extends Controller
{
    /**
     * The gym bookings of a day (today unless ?tanggal=), with the check-in
     * receipt of those already checked in.
     */
    public function index(Request $request)
    {
        $request->validate(['tanggal' => 'nullable|date_format:Y-m-d']);

        $data = DB::table('booking_gym')
            ->join('member', 'booking_gym.id_member', '=', 'member.id_member')
            ->leftJoin('presensi_gym', 'presensi_gym.id_booking_gym', '=', 'booking_gym.id_booking_gym')
            ->select(
                'booking_gym.id_booking_gym',
                'member.member_id',
                'member.nama_member',
                'booking_gym.tanggal',
                'booking_gym.slot_waktu',
                'booking_gym.status',
                'presensi_gym.id_presensi_gym',
                'presensi_gym.no_struk'
            )
            ->where('booking_gym.tanggal', $request->query('tanggal', Carbon::today()->toDateString()))
            ->where('booking_gym.status', '!=', BookingService::GYM_CANCELLED)
            ->orderBy('booking_gym.slot_waktu')
            ->orderBy('member.nama_member')
            ->orderBy('booking_gym.id_booking_gym');

        return $this->paginated($data, $request, null, 'Data Presensi Gym Berhasil Ditampilkan!');
    }

    /**
     * The kasir checks a member in, on the booking date only.
     */
    public function update(Request $request, $id, AttendanceService $attendance)
    {
        return response()->json([
            'message' => 'Presensi Gym berhasil dicatat.',
            'data'    => $attendance->checkInGym((int) $id, $this->cashierId($request)),
        ]);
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

        return $this->ok($data);
    }
}
