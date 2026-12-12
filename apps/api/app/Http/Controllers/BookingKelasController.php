<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\BookingService;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingKelasController extends Controller
{
    public function __construct(private BookingService $bookings)
    {
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'id_member'        => $user instanceof Member ? 'nullable' : 'required|exists:member,id_member,deleted_at,NULL',
            'id_jadwal_harian' => 'required|exists:jadwal_harian,id_jadwal_harian',
        ]);

        // A member can only book for themselves
        $idMember = $user instanceof Member ? $user->id_member : (int) $validated['id_member'];

        $result = $this->bookings->bookKelas($idMember, (int) $validated['id_jadwal_harian']);

        return response()->json([
            'message' => 'Booking kelas berhasil.',
            'data'    => $result,
        ], 201);
    }

    /**
     * A member's bookings that haven't happened yet.
     */
    public function show(Request $request, $id_member)
    {
        $this->abortUnlessSelf($request, $id_member);

        $data = DB::table('booking_kelas')
            ->join('jadwal_harian', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->join('instruktur', 'instruktur.id_instruktur', '=', DB::raw(ScheduleService::teacherSql()))
            ->where('booking_kelas.id_member', $id_member)
            ->where('booking_kelas.status', BookingService::KELAS_BOOKED)
            ->where('jadwal_harian.hari', '>=', Carbon::today()->toDateString())
            ->select(
                'booking_kelas.id_booking_kelas',
                'booking_kelas.no_booking',
                'booking_kelas.jenis',
                'booking_kelas.harga',
                'jadwal_harian.id_jadwal_harian',
                'jadwal_harian.hari',
                'jadwal_umum.jam',
                'kelas.nama_kelas',
                'instruktur.nama_instruktur'
            )
            ->orderBy('jadwal_harian.hari')
            ->orderBy('jadwal_umum.jam')
            ->get();

        return response()->json(['data' => $data]);
    }

    /**
     * Cancel a booking before the class day and refund it. The row stays,
     * marked cancelled.
     */
    public function destroy(Request $request, $id)
    {
        $booking = DB::table('booking_kelas')->where('id_booking_kelas', $id)->first();

        if (!$booking) {
            return response()->json(['message' => 'Booking tidak ditemukan.'], 404);
        }

        $user = $request->user();
        if ($user instanceof Member && $user->id_member != $booking->id_member) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $this->bookings->cancelKelas((int) $id);

        return response()->json(['message' => 'Booking kelas dibatalkan.']);
    }
}
