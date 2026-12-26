<?php

namespace App\Http\Controllers;

use App\Http\Resources\BookingGymResource;
use App\Models\BookingGym;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BookingGymController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    /**
     * The signed-in member books a gym slot for themselves, or the kasir for
     * the member in id_member.
     */
    public function store(Request $request)
    {
        $request->validate([
            'tanggal'    => 'required|date_format:Y-m-d',
            'slot_waktu' => 'required|string',
            'id_member'  => 'nullable|integer',
        ]);

        $booking = $this->bookings->bookGym(
            $this->bookingMemberId($request),
            $request->tanggal,
            $request->slot_waktu,
            $this->kasirId($request),
        );

        return $this->ok(new BookingGymResource($booking), 'Booking gym berhasil.', 201);
    }

    /**
     * The gym slots of a date with the places taken, for the booking screen.
     * For the kasir a slot stays open while it is running.
     */
    public function slots(Request $request)
    {
        $request->validate(['tanggal' => 'nullable|date_format:Y-m-d']);

        return $this->ok($this->bookings->gymSlots(
            $request->query('tanggal', Carbon::today()->toDateString()),
            $this->kasirId($request) !== null,
        ), 'Slot Gym');
    }

    /**
     * A member's gym bookings from today on (FR-BKG-02). One that is already
     * checked in stays listed, since it uses up the day.
     */
    public function mine(Request $request)
    {
        $bookings = $this->bookings->upcomingGym($this->memberId($request));

        return $this->ok(
            BookingGymResource::collection($bookings),
            $bookings->isEmpty() ? 'Belum ada booking gym.' : 'Booking gym',
        );
    }

    /**
     * Cancel a booking by its id. The row stays with status cancelled.
     */
    public function destroy(Request $request, $id)
    {
        $booking = BookingGym::find((int) $id);
        if (!$booking) {
            return response()->json(['message' => 'Booking gym tidak ditemukan.'], 404);
        }
        if (!$this->ownsBooking($request, $booking)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke data ini.'], 403);
        }

        $this->bookings->cancelGym($booking);

        return $this->ok(new BookingGymResource($booking), 'Booking gym dibatalkan.');
    }
}
