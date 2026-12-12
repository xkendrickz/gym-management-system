<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingGymController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function store(Request $request)
    {
        // A member can only book for themselves
        if ($request->user() instanceof Member) {
            $request->merge(['id_member' => $request->user()->id_member]);
        }

        $request->validate([
            'id_member'  => 'required|exists:member,id_member,deleted_at,NULL',
            'tanggal'    => 'required|date_format:Y-m-d',
            'slot_waktu' => 'required|string',
        ]);

        $booking = $this->bookings->bookGym((int) $request->id_member, $request->tanggal, $request->slot_waktu);

        return response([
            'message' => 'Add Booking Gym Success',
            'data'    => $booking,
        ], 201);
    }

    public function show(Request $request, $id_member)
    {
        $this->abortUnlessSelf($request, $id_member);

        $bookingGyms = DB::table('booking_gym')
            ->where('id_member', $id_member)
            ->where('status', BookingService::GYM_BOOKED)
            ->orderBy('tanggal')
            ->get();

        return response([
            'message' => $bookingGyms->isEmpty() ? 'No Booking Gym Found' : 'Retrieve Booking Gym Success',
            'data'    => $bookingGyms,
        ], 200);
    }

    public function destroy(Request $request, $id_member, $tanggal)
    {
        $this->abortUnlessSelf($request, $id_member);

        $bookingGym = DB::table('booking_gym')
            ->where('id_member', $id_member)
            ->where('tanggal', $tanggal)
            ->where('status', BookingService::GYM_BOOKED)
            ->first();

        if (is_null($bookingGym)) {
            return response(['message' => 'Booking Gym Not Found', 'data' => null], 404);
        }

        $this->bookings->cancelGym($bookingGym);

        return response(['message' => 'Cancel Booking Gym Success', 'data' => $bookingGym], 200);
    }
}
