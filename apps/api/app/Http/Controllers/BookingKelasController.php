<?php

namespace App\Http\Controllers;

use App\Enums\ClassBookingStatus;
use App\Http\Resources\BookingKelasResource;
use App\Models\BookingKelas;
use App\Models\Member;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookingKelasController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'id_member'        => $user instanceof Member ? 'nullable' : ['required', Rule::exists('member', 'id_member')->whereNull('deleted_at')],
            'id_jadwal_harian' => 'required|exists:jadwal_harian,id_jadwal_harian',
        ]);

        // A member can only book for themselves
        $idMember = $user instanceof Member ? $user->id_member : (int) $validated['id_member'];

        $booking = $this->bookings->bookKelas($idMember, (int) $validated['id_jadwal_harian']);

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
    public function show(Request $request, $id_member)
    {
        $this->abortUnlessSelf($request, $id_member);

        $data = BookingKelas::with('jadwalHarian.kelas', 'jadwalHarian.instruktur', 'jadwalHarian.pengganti')
            ->where('id_member', (int) $id_member)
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

        $user = $request->user();
        if ($user instanceof Member && $user->id_member !== $booking->id_member) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke data ini.'], 403);
        }

        $this->bookings->cancelKelas($booking->id_booking_kelas);

        return $this->ok(null, 'Booking kelas dibatalkan.');
    }
}
