<?php

namespace App\Services;

use App\Enums\ClassBookingStatus;
use App\Enums\GymBookingStatus;
use App\Enums\PaymentType;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\BookingGym;
use App\Models\BookingKelas;
use App\Models\Instruktur;
use App\Models\JadwalHarian;
use App\Models\Pegawai;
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
     * Mark a member present, once: the teaching instructor on the session
     * date (FR-ATT-02), or the MO from the start of the class to two days
     * after it, for one the instructor missed (FR-ATT-07). The receipt values
     * are stored now (NFR-DAT-02).
     */
    public function markKelas(int $idBooking, Instruktur|Pegawai $by): PresensiKelas
    {
        return DB::transaction(function () use ($idBooking, $by) {
            $booking = BookingKelas::with('member', 'paket')->lockForUpdate()->find($idBooking)
                ?? throw new BusinessRuleException('Booking tidak ditemukan.', 404);

            $session = $this->schedule->lock((int) $booking->id_jadwal_harian);
            if ($by instanceof Instruktur && $session->teacherId() !== $by->id_instruktur) {
                throw new BusinessRuleException('Anda bukan instruktur kelas ini.', 403);
            }
            if ($booking->status === ClassBookingStatus::Attended) {
                throw new BusinessRuleException('Member sudah presensi untuk kelas ini.', 409);
            }
            if ($booking->status !== ClassBookingStatus::Booked) {
                throw new BusinessRuleException('Booking ini sudah dibatalkan.');
            }
            if ($by instanceof Instruktur && !$session->isToday()) {
                throw new BusinessRuleException('Presensi hanya bisa dicatat pada hari kelas.');
            }
            if ($by instanceof Pegawai) {
                $this->assertAttendanceOpen($session);
                if ($session->startsAt()->gt(Carbon::now())) {
                    throw new BusinessRuleException('Kelas ini belum dimulai.');
                }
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
                'id_pegawai'           => $by instanceof Pegawai ? $by->id_pegawai : null,
            ]);
        });
    }

    /**
     * The MO types when a session started and ended, once, from the session
     * date to two days after it (BR-29). Lateness is stored on the row and
     * credited to the instructor who taught: the substitute when the session
     * is Digantikan (BR-22).
     *
     * @param  string  $mulai  start time, H:i
     * @param  string  $selesai  end time, H:i
     */
    public function recordInstruktur(int $idJadwalHarian, string $mulai, string $selesai, ?int $idPegawai): PresensiInstruktur
    {
        return DB::transaction(function () use ($idJadwalHarian, $mulai, $selesai, $idPegawai) {
            $session = $this->lockUnrecorded($idJadwalHarian);
            $this->assertAttendanceOpen($session);

            return $this->create($session, $this->times($session, $mulai, $selesai), $idPegawai);
        });
    }

    /**
     * The instructor starts the class now (FR-ATT-04): from half an hour
     * before the scheduled time until the class should be over. After that
     * "now" says nothing about the start, so the times are typed.
     */
    public function startInstruktur(int $idJadwalHarian, ?int $idPegawai): PresensiInstruktur
    {
        return DB::transaction(function () use ($idJadwalHarian, $idPegawai) {
            $session = $this->lockUnrecorded($idJadwalHarian);
            $now = Carbon::now();

            if ($now->lt($session->startOpensAt())) {
                $early = (int) config('gym.presensi.mulai_awal_menit');
                throw new BusinessRuleException("Kelas baru bisa dimulai {$early} menit sebelum jadwalnya.");
            }
            if ($now->gte($session->endsAt())) {
                throw new BusinessRuleException('Kelas ini seharusnya sudah selesai. Ketik jam mulai dan selesainya.');
            }

            return $this->create($session, $this->startedAt($session, $now), $idPegawai);
        });
    }

    /**
     * End a running class now, on the session date.
     */
    public function finishInstruktur(int $idJadwalHarian): PresensiInstruktur
    {
        return DB::transaction(function () use ($idJadwalHarian) {
            $session = $this->schedule->lock($idJadwalHarian);
            $presensi = $session->presensiInstruktur
                ?? throw new BusinessRuleException('Kelas ini belum dimulai.', 404);

            if ($presensi->selesai_kelas !== null) {
                throw new BusinessRuleException('Kelas ini sudah selesai.', 409);
            }
            if (!$session->isToday()) {
                throw new BusinessRuleException('Hari kelas sudah lewat. Ketik jam selesainya.');
            }
            if (Carbon::now()->lte(Carbon::parse($presensi->mulai_kelas))) {
                throw new BusinessRuleException('Kelas ini baru saja dimulai.');
            }
            $presensi->update(['selesai_kelas' => Carbon::now()]);

            return $presensi;
        });
    }

    /**
     * Correct the times on the day they were recorded or the session date.
     * After that they are final, since reports may have been printed from
     * them. A class left running can still be ended until two days after it.
     */
    public function correctInstruktur(int $idJadwalHarian, string $mulai, ?string $selesai, ?int $idPegawai): PresensiInstruktur
    {
        return DB::transaction(function () use ($idJadwalHarian, $mulai, $selesai, $idPegawai) {
            $session = $this->schedule->lock($idJadwalHarian);
            $presensi = $session->presensiInstruktur
                ?? throw new BusinessRuleException('Presensi instruktur untuk jadwal ini belum dicatat.', 404);

            if (!$this->correctable($session, $presensi)) {
                throw new BusinessRuleException('Presensi instruktur hanya bisa dikoreksi pada hari dicatat.');
            }
            if ($selesai === null && !$session->isToday()) {
                throw new BusinessRuleException('Isi jam selesai kelas.');
            }
            $presensi->update([...$this->times($session, $mulai, $selesai), 'id_pegawai' => $idPegawai]);

            return $presensi;
        });
    }

    public function correctable(JadwalHarian $session, PresensiInstruktur $presensi): bool
    {
        return $session->isToday()
            || $presensi->dicatat_pada?->isToday()
            || ($presensi->selesai_kelas === null && $session->attendanceOpen());
    }

    /**
     * Lock a session that takes place and has no instructor attendance yet.
     */
    private function lockUnrecorded(int $idJadwalHarian): JadwalHarian
    {
        $session = $this->schedule->lock($idJadwalHarian);

        if ($session->status === SessionStatus::Libur) {
            throw new BusinessRuleException('Kelas ini diliburkan.');
        }
        if ($session->presensiInstruktur()->exists()) {
            throw new BusinessRuleException('Presensi instruktur untuk jadwal ini sudah dicatat.', 409);
        }

        return $session;
    }

    private function assertAttendanceOpen(JadwalHarian $session): void
    {
        if (!$session->attendanceOpen()) {
            $days = (int) config('gym.presensi.susulan_hari');
            throw new BusinessRuleException(
                $session->hari->isFuture()
                    ? 'Kelas ini belum berlangsung.'
                    : "Presensi hanya bisa dicatat sampai {$days} hari setelah kelas."
            );
        }
    }

    /**
     * @param  array<string, mixed>  $times
     */
    private function create(JadwalHarian $session, array $times, ?int $idPegawai): PresensiInstruktur
    {
        return PresensiInstruktur::create([
            'id_jadwal_harian' => $session->id_jadwal_harian,
            'id_instruktur'    => $session->teacherId(),
            'id_pegawai'       => $idPegawai,
            'dicatat_pada'     => Carbon::now(),
            ...$times,
        ]);
    }

    /**
     * The typed times and the minutes late. The columns are timestamps, so
     * the H:i times are anchored to the class date.
     *
     * @return array<string, mixed>
     */
    private function times(JadwalHarian $session, string $mulai, ?string $selesai): array
    {
        $tanggal = $session->hari->toDateString();
        $mulaiAt = Carbon::parse("{$tanggal} {$mulai}");
        $selesaiAt = $selesai === null ? null : Carbon::parse("{$tanggal} {$selesai}");
        if ($mulaiAt->gt(Carbon::now()) || $selesaiAt?->gt(Carbon::now())) {
            throw new BusinessRuleException('Jam yang diisi belum terjadi.');
        }

        return [...$this->startedAt($session, $mulaiAt), 'selesai_kelas' => $selesaiAt];
    }

    /**
     * A start time and how many minutes late it was (BR-22).
     *
     * @return array{mulai_kelas: Carbon, terlambat_menit: int}
     */
    private function startedAt(JadwalHarian $session, Carbon $mulai): array
    {
        $jadwal = $session->startsAt();

        return [
            'mulai_kelas'     => $mulai,
            'terlambat_menit' => $mulai->gt($jadwal) ? (int) $jadwal->diffInMinutes($mulai) : 0,
        ];
    }
}
