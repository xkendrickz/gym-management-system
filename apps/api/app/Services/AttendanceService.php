<?php

namespace App\Services;

use App\Enums\ClassBookingStatus;
use App\Enums\GymBookingStatus;
use App\Enums\PaymentType;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\BookingGym;
use App\Models\BookingKelas;
use App\Models\JadwalHarian;
use App\Models\PresensiGym;
use App\Models\PresensiInstruktur;
use App\Models\PresensiKelas;
use App\Support\Struk;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Gym check-in, class attendance and instructor attendance (FR-ATT).
 * Each runs in one transaction with the booking or session locked, so a
 * second request for the same row waits and then finds it done.
 */
class AttendanceService
{
    public function __construct(private ScheduleService $schedule) {}

    /**
     * The kasir checks a member in, once, on the booking date (FR-ATT-01).
     */
    public function checkInGym(int $idBooking, ?int $idPegawai): PresensiGym
    {
        return DB::transaction(function () use ($idBooking, $idPegawai) {
            $booking = BookingGym::lockForUpdate()->find($idBooking)
                ?? throw new BusinessRuleException('Booking tidak ditemukan.', 404);

            if ($booking->status === GymBookingStatus::Attended) {
                throw new BusinessRuleException('Member sudah presensi untuk booking ini.', 409);
            }
            if ($booking->status === GymBookingStatus::Cancelled) {
                throw new BusinessRuleException('Booking ini sudah dibatalkan.');
            }
            if (!$booking->tanggal->isSameDay(Carbon::today())) {
                throw new BusinessRuleException('Presensi hanya bisa dicatat pada tanggal booking.');
            }

            $booking->update(['status' => GymBookingStatus::Attended]);

            return PresensiGym::create([
                'id_booking_gym' => $idBooking,
                'no_struk'       => Struk::number($idBooking),
                'tanggal'        => Carbon::now()->format('Y-m-d H:i:s'),
                'id_pegawai'     => $idPegawai,
            ]);
        });
    }

    /**
     * The teaching instructor marks a member present, once, on the session
     * date (FR-ATT-02). The receipt values are stored now (NFR-DAT-02).
     *
     * @param  int|null  $idInstruktur  the caller when an instructor; null skips the teacher check
     */
    public function markKelas(int $idBooking, ?int $idInstruktur): PresensiKelas
    {
        return DB::transaction(function () use ($idBooking, $idInstruktur) {
            $booking = BookingKelas::with('member', 'paket')->lockForUpdate()->find($idBooking)
                ?? throw new BusinessRuleException('Booking tidak ditemukan.', 404);

            $session = $this->schedule->lock((int) $booking->id_jadwal_harian);
            if ($idInstruktur !== null && $session->teacherId() !== $idInstruktur) {
                throw new BusinessRuleException('Anda bukan instruktur kelas ini.', 403);
            }
            if ($booking->status === ClassBookingStatus::Attended) {
                throw new BusinessRuleException('Member sudah presensi untuk kelas ini.', 409);
            }
            if ($booking->status !== ClassBookingStatus::Booked) {
                throw new BusinessRuleException('Booking ini sudah dibatalkan.');
            }
            if (!$session->isToday()) {
                throw new BusinessRuleException('Presensi hanya bisa dicatat pada hari kelas.');
            }

            $booking->update(['status' => ClassBookingStatus::Attended]);

            return PresensiKelas::create([
                'id_booking_kelas'     => $idBooking,
                'no_struk'             => Struk::number($idBooking),
                'tanggal'              => Carbon::now()->format('Y-m-d H:i:s'),
                'harga'                => $booking->harga,
                'sisa_deposit_reguler' => $booking->jenis === PaymentType::Reguler ? $booking->member->sisa_deposit_reguler : null,
                'sisa_paket'           => $booking->paket?->jumlah_deposit_paket,
                'berlaku_sampai'       => $booking->paket?->berlaku_sampai,
            ]);
        });
    }

    /**
     * The MO records when a session started and ended, once, on the session
     * date. Lateness is stored on the row and credited to the instructor who
     * taught: the substitute when the session is Digantikan (BR-22).
     *
     * @param  string  $mulai  start time, H:i
     * @param  string  $selesai  end time, H:i
     */
    public function recordInstruktur(int $idJadwalHarian, string $mulai, string $selesai): PresensiInstruktur
    {
        return DB::transaction(function () use ($idJadwalHarian, $mulai, $selesai) {
            $session = $this->schedule->lock($idJadwalHarian);

            if ($session->status === SessionStatus::Libur) {
                throw new BusinessRuleException('Kelas ini diliburkan.');
            }
            if (!$session->isToday()) {
                throw new BusinessRuleException('Presensi instruktur hanya bisa dicatat pada hari kelas.');
            }
            if ($session->presensiInstruktur()->exists()) {
                throw new BusinessRuleException('Presensi instruktur untuk jadwal ini sudah dicatat.', 409);
            }

            return PresensiInstruktur::create([
                'id_jadwal_harian' => $idJadwalHarian,
                'id_instruktur'    => $session->teacherId(),
                ...$this->times($session, $mulai, $selesai),
            ]);
        });
    }

    /**
     * Correct mistyped times on the session date. After that they are final,
     * since reports may have been printed from them.
     */
    public function correctInstruktur(int $idJadwalHarian, string $mulai, string $selesai): PresensiInstruktur
    {
        return DB::transaction(function () use ($idJadwalHarian, $mulai, $selesai) {
            $session = $this->schedule->lock($idJadwalHarian);
            $presensi = $session->presensiInstruktur
                ?? throw new BusinessRuleException('Presensi instruktur untuk jadwal ini belum dicatat.', 404);

            if (!$session->isToday()) {
                throw new BusinessRuleException('Presensi instruktur hanya bisa dikoreksi pada hari kelas.');
            }
            $presensi->update($this->times($session, $mulai, $selesai));

            return $presensi;
        });
    }

    /**
     * The recorded times and the minutes late (BR-22). The columns are
     * timestamps, so the H:i times are anchored to the class date.
     *
     * @return array{mulai_kelas: Carbon, selesai_kelas: Carbon, terlambat_menit: int}
     */
    private function times(JadwalHarian $session, string $mulai, string $selesai): array
    {
        $tanggal = $session->hari->toDateString();
        $mulaiAt = Carbon::parse("{$tanggal} {$mulai}");
        $selesaiAt = Carbon::parse("{$tanggal} {$selesai}");
        if ($selesaiAt->gt(Carbon::now())) {
            throw new BusinessRuleException('Jam selesai belum terjadi. Catat presensi setelah kelas selesai.');
        }
        $jadwalJam = $session->startsAt();

        return [
            'mulai_kelas'     => $mulaiAt,
            'selesai_kelas'   => $selesaiAt,
            'terlambat_menit' => $mulaiAt->greaterThan($jadwalJam) ? (int) $jadwalJam->diffInMinutes($mulaiAt) : 0,
        ];
    }
}
