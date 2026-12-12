<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\PresensiInstruktur;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Gym check-in, class attendance and instructor attendance (FR-ATT).
 * Each runs in one transaction with the booking or session locked, so a
 * second request for the same row waits and then finds it done.
 */
class AttendanceService
{
    public function __construct(private ScheduleService $schedule)
    {
    }

    /**
     * The kasir checks a member in, once, on the booking date (FR-ATT-01).
     *
     * @return array{id_presensi_gym:int, no_struk:string, tanggal:string}
     */
    public function checkInGym(int $idBooking, ?int $idPegawai): array
    {
        return DB::transaction(function () use ($idBooking, $idPegawai) {
            $booking = DB::table('booking_gym')->where('id_booking_gym', $idBooking)->lockForUpdate()->first();

            if (!$booking) {
                throw new BusinessRuleException('Booking tidak ditemukan.', 404);
            }
            if ((int) $booking->status === BookingService::GYM_ATTENDED) {
                throw new BusinessRuleException('Member sudah presensi untuk booking ini.', 409);
            }
            if ((int) $booking->status === BookingService::GYM_CANCELLED) {
                throw new BusinessRuleException('Booking ini sudah dibatalkan.');
            }
            if (Carbon::parse($booking->tanggal)->toDateString() !== Carbon::today()->toDateString()) {
                throw new BusinessRuleException('Presensi hanya bisa dicatat pada tanggal booking.');
            }

            DB::table('booking_gym')->where('id_booking_gym', $idBooking)->update(['status' => BookingService::GYM_ATTENDED]);

            $now = Carbon::now();
            $noStruk = $now->format('y.m') . '.' . $idBooking;

            $id = DB::table('presensi_gym')->insertGetId([
                'id_booking_gym' => $idBooking,
                'no_struk'       => $noStruk,
                'tanggal'        => $now->format('Y-m-d H:i:s'),
                'id_pegawai'     => $idPegawai,
            ], 'id_presensi_gym');

            return ['id_presensi_gym' => $id, 'no_struk' => $noStruk, 'tanggal' => $now->format('Y-m-d H:i:s')];
        });
    }

    /**
     * The teaching instructor marks a member present, once, on the session
     * date (FR-ATT-02). The receipt values are stored now (NFR-DAT-02).
     *
     * @param int|null $idInstruktur the caller when an instructor; null skips the teacher check
     */
    public function markKelas(int $idBooking, ?int $idInstruktur): int
    {
        return DB::transaction(function () use ($idBooking, $idInstruktur) {
            $booking = DB::table('booking_kelas')->where('id_booking_kelas', $idBooking)->lockForUpdate()->first();

            if (!$booking) {
                throw new BusinessRuleException('Booking tidak ditemukan.', 404);
            }

            $session = $this->schedule->find((int) $booking->id_jadwal_harian);
            if ($idInstruktur !== null && ScheduleService::teacher($session) !== $idInstruktur) {
                throw new BusinessRuleException('Anda bukan instruktur kelas ini.', 403);
            }
            if ((int) $booking->status === BookingService::KELAS_ATTENDED) {
                throw new BusinessRuleException('Member sudah presensi untuk kelas ini.', 409);
            }
            if ((int) $booking->status !== BookingService::KELAS_BOOKED) {
                throw new BusinessRuleException('Booking ini sudah dibatalkan.');
            }
            if (Carbon::parse($session->hari)->toDateString() !== Carbon::today()->toDateString()) {
                throw new BusinessRuleException('Presensi hanya bisa dicatat pada hari kelas.');
            }

            DB::table('booking_kelas')
                ->where('id_booking_kelas', $idBooking)
                ->update(['status' => BookingService::KELAS_ATTENDED]);

            $paket = $booking->id_deposit_paket
                ? DB::table('deposit_paket')->where('id_deposit_paket', $booking->id_deposit_paket)->first()
                : null;
            $now = Carbon::now();

            return DB::table('presensi_kelas')->insertGetId([
                'id_booking_kelas'     => $idBooking,
                'no_struk'             => $now->format('y.m') . '.' . $idBooking,
                'tanggal'              => $now->format('Y-m-d H:i:s'),
                'harga'                => $booking->harga,
                'sisa_deposit_reguler' => $booking->jenis === 'reguler'
                    ? DB::table('member')->where('id_member', $booking->id_member)->value('sisa_deposit_reguler')
                    : null,
                'sisa_paket'           => $paket?->jumlah_deposit_paket,
                'berlaku_sampai'       => $paket?->berlaku_sampai,
            ], 'id_presensi_kelas');
        });
    }

    /**
     * The MO records when a session started and ended, once, on the session
     * date. Lateness is stored on the row and credited to the instructor who
     * taught: the substitute when the session is Digantikan (BR-22).
     *
     * @param string $mulai   start time, H:i
     * @param string $selesai end time, H:i
     */
    public function recordInstruktur(int $idJadwalHarian, string $mulai, string $selesai): PresensiInstruktur
    {
        return DB::transaction(function () use ($idJadwalHarian, $mulai, $selesai) {
            DB::table('jadwal_harian')->where('id_jadwal_harian', $idJadwalHarian)->lockForUpdate()->first();
            $session = $this->schedule->find($idJadwalHarian);

            if ((int) $session->status === ScheduleService::LIBUR) {
                throw new BusinessRuleException('Kelas ini diliburkan.');
            }
            if (Carbon::parse($session->hari)->toDateString() !== Carbon::today()->toDateString()) {
                throw new BusinessRuleException('Presensi instruktur hanya bisa dicatat pada hari kelas.');
            }
            if (DB::table('presensi_instruktur')->where('id_jadwal_harian', $idJadwalHarian)->exists()) {
                throw new BusinessRuleException('Presensi instruktur untuk jadwal ini sudah dicatat.', 409);
            }

            // The columns are timestamps, so anchor the H:i times to the class date
            $tanggal = Carbon::parse($session->hari)->toDateString();
            $mulaiAt = Carbon::parse("{$tanggal} {$mulai}");
            $jadwalJam = ScheduleService::startsAt($session);

            return PresensiInstruktur::create([
                'id_jadwal_harian' => $idJadwalHarian,
                'id_instruktur'    => ScheduleService::teacher($session),
                'mulai_kelas'      => $mulaiAt,
                'selesai_kelas'    => Carbon::parse("{$tanggal} {$selesai}"),
                'terlambat_menit'  => $mulaiAt->greaterThan($jadwalJam) ? (int) $jadwalJam->diffInMinutes($mulaiAt) : 0,
            ]);
        });
    }
}
