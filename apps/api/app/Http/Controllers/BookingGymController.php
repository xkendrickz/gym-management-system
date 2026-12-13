<?php

namespace App\Http\Controllers;

use App\Enums\GymBookingStatus;
use App\Http\Resources\BookingGymResource;
use App\Models\BookingGym;
use App\Models\Member;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingGymController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function store(Request $request)
    {
        // A member can only book for themselves
        if ($request->user() instanceof Member) {
            $request->merge(['id_member' => $request->user()->id_member]);
        }

        $request->validate([
            'id_member'  => ['required', Rule::exists('member', 'id_member')->whereNull('deleted_at')],
            'tanggal'    => 'required|date_format:Y-m-d',
            'slot_waktu' => 'required|string',
        ]);

        $booking = $this->bookings->bookGym((int) $request->id_member, $request->tanggal, $request->slot_waktu);

        return $this->ok(new BookingGymResource($booking), 'Booking gym berhasil.', 201);
    }

    /**
     * The gym slots of a date with the places taken, for the booking screen.
     */
    public function slots(Request $request)
    {
        $request->validate(['tanggal' => 'nullable|date_format:Y-m-d']);

        return $this->ok($this->bookings->gymSlots($request->query('tanggal', Carbon::today()->toDateString())), 'Slot Gym');
    }

    /**
     * A member's upcoming gym bookings (FR-BKG-02).
     */
    public function show(Request $request, $id_member)
    {
        $this->abortUnlessSelf($request, $id_member);

        $bookings = BookingGym::where('id_member', (int) $id_member)
            ->where('status', GymBookingStatus::Booked)
            ->where('tanggal', '>=', Carbon::today()->toDateString())
            ->orderBy('tanggal')
            ->get();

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
        $this->abortUnlessSelf($request, $booking->id_member);

        $this->bookings->cancelGym($booking);

        return $this->ok(new BookingGymResource($booking), 'Booking gym dibatalkan.');
    }

    /**
     * Cancel by member and date, the path older app versions call.
     */
    public function destroyByDate(Request $request, $id_member, $tanggal)
    {
        $this->abortUnlessSelf($request, $id_member);

        $booking = BookingGym::where('id_member', (int) $id_member)
            ->where('tanggal', $tanggal)
            ->where('status', GymBookingStatus::Booked)
            ->first();
        if (!$booking) {
            return response()->json(['message' => 'Booking gym tidak ditemukan.'], 404);
        }

        $this->bookings->cancelGym($booking);

        return $this->ok(new BookingGymResource($booking), 'Booking gym dibatalkan.');
    }
}
