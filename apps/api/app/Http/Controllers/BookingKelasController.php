<?php

namespace App\Http\Controllers;

use App\Http\Resources\BookingKelasResource;
use App\Models\BookingKelas;
use App\Services\BookingService;
use Illuminate\Http\Request;

class BookingKelasController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    /**
     * The signed-in member books a class session for themselves, or the kasir
     * for the member in id_member.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_jadwal_harian' => 'bail|required|integer|exists:jadwal_harian,id_jadwal_harian',
            'id_member'        => 'nullable|integer',
        ]);

        $booking = $this->bookings->bookKelas(
            $this->bookingMemberId($request),
            (int) $validated['id_jadwal_harian'],
            $this->kasirId($request),
        );

        return $this->ok(
            new BookingKelasResource($booking->load('jadwalHarian.kelas', 'jadwalHarian.instruktur', 'jadwalHarian.pengganti')),
            'Booking kelas berhasil.',
            201,
        );
    }

    /**
     * A member's bookings that haven't happened yet. Refunded Libur bookings
     * stay listed so the member sees the class is off (Q-8).
     */
    public function mine(Request $request)
    {
        return $this->ok(BookingKelasResource::collection($this->bookings->upcomingKelas($this->memberId($request))));
    }

    /**
     * Cancel a booking before the class day, or within a few minutes of
     * making it, and refund it. The row stays, marked cancelled.
     */
    public function destroy(Request $request, $id)
    {
        $booking = BookingKelas::find((int) $id);
        if (!$booking) {
            return response()->json(['message' => 'Booking tidak ditemukan.'], 404);
        }

        if (!$this->ownsBooking($request, $booking)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke data ini.'], 403);
        }

        $this->bookings->cancelKelas($booking->id_booking_kelas);

        return $this->ok(null, 'Booking kelas dibatalkan.');
    }
}
