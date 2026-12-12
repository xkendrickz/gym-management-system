<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Members booking a class session (a jadwal_harian row).
 *
 * A booking is paid from a class package (deposit_paket) for that class when
 * the member has sessions left on one that hasn't expired, otherwise from the
 * regular deposit at the class's tarif. Cancelling refunds the same source.
 */
class BookingKelasController extends Controller
{
    private const KAPASITAS = 10;

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'id_member'        => $user instanceof Member ? 'nullable' : 'required|exists:member,id_member',
            'id_jadwal_harian' => 'required|exists:jadwal_harian,id_jadwal_harian',
        ]);

        // A member can only book for themselves
        $idMember = $user instanceof Member ? $user->id_member : (int) $validated['id_member'];

        return DB::transaction(function () use ($idMember, $validated) {
            $member = DB::table('member')->where('id_member', $idMember)->lockForUpdate()->first();

            if ((int) $member->status !== 1) {
                return response()->json(['message' => 'Member belum aktif.'], 400);
            }

            $jadwal = DB::table('jadwal_harian')
                ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
                ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
                ->where('jadwal_harian.id_jadwal_harian', $validated['id_jadwal_harian'])
                ->select('jadwal_harian.id_jadwal_harian', 'jadwal_harian.hari', 'kelas.id_kelas', 'kelas.tarif')
                ->first();

            if (Carbon::parse($jadwal->hari)->lt(Carbon::today())) {
                return response()->json(['message' => 'Jadwal kelas sudah lewat.'], 400);
            }

            $libur = DB::table('izin')
                ->where('id_jadwal_harian', $jadwal->id_jadwal_harian)
                ->where('konfirmasi', 1)
                ->exists();
            if ($libur) {
                return response()->json(['message' => 'Kelas ini diliburkan.'], 400);
            }

            $sudahBooking = DB::table('booking_kelas')
                ->where('id_member', $idMember)
                ->where('id_jadwal_harian', $jadwal->id_jadwal_harian)
                ->exists();
            if ($sudahBooking) {
                return response()->json(['message' => 'Member sudah booking kelas ini.'], 400);
            }

            $peserta = DB::table('booking_kelas')->where('id_jadwal_harian', $jadwal->id_jadwal_harian)->count();
            if ($peserta >= self::KAPASITAS) {
                return response()->json(['message' => 'Kuota kelas sudah penuh.'], 400);
            }

            $paket = DB::table('deposit_paket')
                ->where('id_member', $idMember)
                ->where('id_kelas', $jadwal->id_kelas)
                ->where('jumlah_deposit_paket', '>', 0)
                ->whereDate('berlaku_sampai', '>=', Carbon::today())
                ->orderBy('berlaku_sampai')
                ->lockForUpdate()
                ->first();

            if ($paket) {
                $jenis = 'paket';
                DB::table('deposit_paket')->where('id_deposit_paket', $paket->id_deposit_paket)
                    ->decrement('jumlah_deposit_paket');
                DB::table('member')->where('id_member', $idMember)
                    ->where('sisa_deposit_paket', '>', 0)
                    ->decrement('sisa_deposit_paket');
            } elseif ($member->sisa_deposit_reguler >= $jadwal->tarif) {
                $jenis = 'reguler';
                DB::table('member')->where('id_member', $idMember)
                    ->decrement('sisa_deposit_reguler', $jadwal->tarif);
            } else {
                return response()->json(['message' => 'Deposit tidak mencukupi untuk kelas ini.'], 400);
            }

            $id = DB::table('booking_kelas')->insertGetId([
                'id_member'        => $idMember,
                'id_jadwal_harian' => $jadwal->id_jadwal_harian,
                'no_booking'       => 'tmp-' . Str::uuid(),
                'jenis'            => $jenis,
                'status'           => 0,
            ], 'id_booking_kelas');

            $noBooking = now()->format('y.m') . '.' . $id;
            DB::table('booking_kelas')->where('id_booking_kelas', $id)->update(['no_booking' => $noBooking]);

            return response()->json([
                'message' => 'Booking kelas berhasil.',
                'data'    => [
                    'id_booking_kelas' => $id,
                    'no_booking'       => $noBooking,
                    'jenis'            => $jenis,
                ],
            ], 201);
        });
    }

    /**
     * A member's bookings that haven't happened yet.
     */
    public function show(Request $request, $id_member)
    {
        $user = $request->user();
        if ($user instanceof Member && $user->id_member != $id_member) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $data = DB::table('booking_kelas')
            ->join('jadwal_harian', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->join('instruktur', 'jadwal_umum.id_instruktur', '=', 'instruktur.id_instruktur')
            ->where('booking_kelas.id_member', $id_member)
            ->where('booking_kelas.status', 0)
            ->whereDate('jadwal_harian.hari', '>=', Carbon::today())
            ->select(
                'booking_kelas.id_booking_kelas',
                'booking_kelas.no_booking',
                'booking_kelas.jenis',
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
     * Cancel a booking before the class day and refund it.
     */
    public function destroy(Request $request, $id)
    {
        $booking = DB::table('booking_kelas')
            ->join('jadwal_harian', 'booking_kelas.id_jadwal_harian', '=', 'jadwal_harian.id_jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->where('booking_kelas.id_booking_kelas', $id)
            ->select('booking_kelas.*', 'jadwal_harian.hari', 'kelas.id_kelas', 'kelas.tarif')
            ->first();

        if (!$booking) {
            return response()->json(['message' => 'Booking tidak ditemukan.'], 404);
        }

        $user = $request->user();
        if ($user instanceof Member && $user->id_member != $booking->id_member) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ((int) $booking->status === 1 || !Carbon::parse($booking->hari)->gt(Carbon::today())) {
            return response()->json(['message' => 'Booking hanya bisa dibatalkan paling lambat H-1.'], 400);
        }

        DB::transaction(function () use ($booking) {
            if ($booking->jenis === 'paket') {
                $paket = DB::table('deposit_paket')
                    ->where('id_member', $booking->id_member)
                    ->where('id_kelas', $booking->id_kelas)
                    ->orderByDesc('berlaku_sampai')
                    ->first();
                if ($paket) {
                    DB::table('deposit_paket')->where('id_deposit_paket', $paket->id_deposit_paket)
                        ->increment('jumlah_deposit_paket');
                }
                DB::table('member')->where('id_member', $booking->id_member)->increment('sisa_deposit_paket');
            } else {
                DB::table('member')->where('id_member', $booking->id_member)
                    ->increment('sisa_deposit_reguler', $booking->tarif);
            }

            DB::table('booking_kelas')->where('id_booking_kelas', $booking->id_booking_kelas)->delete();
        });

        return response()->json(['message' => 'Booking kelas dibatalkan.']);
    }
}
