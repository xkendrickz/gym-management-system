<?php

namespace App\Http\Controllers;

use App\Enums\GymBookingStatus;
use App\Http\Resources\PresensiGymResource;
use App\Models\BookingGym;
use App\Models\PresensiGym;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PresensiGymController extends Controller
{
    /**
     * The gym bookings of a day (today unless ?tanggal=), with the check-in
     * receipt of those already checked in.
     */
    public function index(Request $request)
    {
        $request->validate(['tanggal' => 'nullable|date_format:Y-m-d']);

        $query = BookingGym::with('member', 'presensi')
            ->join('member', 'booking_gym.id_member', '=', 'member.id_member')
            ->select('booking_gym.*')
            ->where('booking_gym.tanggal', $request->query('tanggal', Carbon::today()->toDateString()))
            ->where('booking_gym.status', '!=', GymBookingStatus::Cancelled)
            ->orderBy('booking_gym.slot_waktu')
            ->orderBy('member.nama_member')
            ->orderBy('booking_gym.id_booking_gym');

        $page = $this->paginate($query, $request);

        return $this->page(PresensiGymResource::collection($page->items()), $page, 'Data Presensi Gym Berhasil Ditampilkan!');
    }

    /**
     * The kasir checks a member in, on the booking date only.
     */
    public function update(Request $request, $id, AttendanceService $attendance)
    {
        $presensi = $attendance->checkInGym((int) $id, $this->cashierId($request));

        return $this->ok([
            'id_presensi_gym' => $presensi->id_presensi_gym,
            'no_struk'        => $presensi->no_struk,
            'tanggal'         => (string) $presensi->tanggal,
        ], 'Presensi Gym berhasil dicatat.');
    }

    /**
     * A gym check-in receipt.
     */
    public function show($id)
    {
        $presensi = PresensiGym::with('booking.member')->find((int) $id);
        if (!$presensi) {
            return response()->json(['message' => 'Data tidak ditemukan.'], 404);
        }

        return $this->ok([
            /** d/m/Y H:i */
            'tanggal'     => Carbon::parse($presensi->tanggal)->format('d/m/Y H:i'),
            'no_struk'    => $presensi->no_struk,
            'member_id'   => $presensi->booking->member->member_id,
            'nama_member' => $presensi->booking->member->nama_member,
            'slot_waktu'  => $presensi->booking->slot_waktu,
        ]);
    }
}
