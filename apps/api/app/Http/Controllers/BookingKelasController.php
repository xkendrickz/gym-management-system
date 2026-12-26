<?php

namespace App\Http\Controllers;

use App\Enums\ClassBookingStatus;
use App\Http\Resources\BookingKelasResource;
use App\Models\BookingKelas;
use App\Models\Member;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BookingKelasController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    /**
     * The signed-in member books a class session for themselves.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_jadwal_harian' => 'bail|required|integer|exists:jadwal_harian,id_jadwal_harian',
        ]);

        $booking = $this->bookings->bookKelas($this->memberId($request), (int) $validated['id_jadwal_harian']);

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
        $data = BookingKelas::with('jadwalHarian.kelas', 'jadwalHarian.instruktur', 'jadwalHarian.pengganti')
            ->where('id_member', $this->memberId($request))
            ->whereIn('status', [ClassBookingStatus::Booked, ClassBookingStatus::Libur])
            ->whereHas('jadwalHarian', fn ($q) => $q->where('hari', '>=', Carbon::today()->toDateString()))
            ->get()
            ->sortBy(fn (BookingKelas $b) => $b->jadwalHarian->hari->toDateString() . ' ' . $b->jadwalHarian->jam)
            ->values();

        return $this->ok(BookingKelasResource::collection($data));
    }

    /**
     * Cancel a booking before the class day and refund it. The row stays,
     * marked cancelled.
     */
    public function destroy(Request $request, $id)
    {
        $booking = BookingKelas::find((int) $id);
        if (!$booking) {
            return response()->json(['message' => 'Booking tidak ditemukan.'], 404);
        }

        if ((int) $booking->id_member !== $this->memberId($request)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke data ini.'], 403);
        }

        $this->bookings->cancelKelas($booking->id_booking_kelas);

        return $this->ok(null, 'Booking kelas dibatalkan.');
    }
}
