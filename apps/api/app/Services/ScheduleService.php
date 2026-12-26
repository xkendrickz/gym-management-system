<?php

namespace App\Services;

use App\Enums\ClassBookingStatus;
use App\Enums\LeaveStatus;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\JadwalHarian;
use App\Models\JadwalUmum;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Daily sessions (jadwal_harian): generation, Libur and substitutes (FR-SCH).
 */
class ScheduleService
{
    private const DAYS = [
        'monday'    => Carbon::MONDAY,
        'tuesday'   => Carbon::TUESDAY,
        'wednesday' => Carbon::WEDNESDAY,
        'thursday'  => Carbon::THURSDAY,
        'friday'    => Carbon::FRIDAY,
        'saturday'  => Carbon::SATURDAY,
        'sunday'    => Carbon::SUNDAY,
    ];

    public function __construct(private BookingService $bookings) {}

    /**
     * SQL for the id of the instructor who teaches a session, for report
     * queries that group on jadwal_harian rows.
     */
    public static function teacherSql(): string
    {
        return 'CASE WHEN jadwal_harian.status = ' . SessionStatus::Digantikan->value
            . ' AND jadwal_harian.id_instruktur_pengganti IS NOT NULL'
            . ' THEN jadwal_harian.id_instruktur_pengganti ELSE jadwal_harian.id_instruktur END';
    }

    /**
     * Lock a session row for the rest of the transaction and return it.
     */
    public function lock(int $idJadwalHarian): JadwalHarian
    {
        return JadwalHarian::with('kelas')->lockForUpdate()->findOrFail($idJadwalHarian);
    }

    /**
     * Create the sessions of the next seven days after $from, one per weekly
     * slot. Each session copies the slot's class, instructor and time, so a
     * later edit of the slot does not move it. Sessions that already exist
     * are skipped, so running it twice adds nothing (BR-24). A slot moved to
     * another day keeps the session it already has that week, unless Libur, and
     * moves from the week after.
     *
     * @return int the number of sessions created
     */
    public function generateWeek(?CarbonInterface $from = null): int
    {
        $from = Carbon::parse($from ?? Carbon::today())->startOfDay();
        $now = Carbon::now();

        $covered = JadwalHarian::takingPlace()
            ->whereBetween('hari', [$from->copy()->addDay()->toDateString(), $from->copy()->addDays(7)->toDateString()])
            ->pluck('id_jadwal_umum');

        $rows = JadwalUmum::whereNotIn('id_jadwal_umum', $covered)
            ->get()
            ->filter(fn (JadwalUmum $slot) => isset(self::DAYS[strtolower($slot->hari)]))
            ->map(fn (JadwalUmum $slot) => [
                'id_jadwal_umum' => $slot->id_jadwal_umum,
                'hari'           => $from->copy()->next(self::DAYS[strtolower($slot->hari)])->toDateString(),
                'id_kelas'       => $slot->id_kelas,
                'id_instruktur'  => $slot->id_instruktur,
                'jam'            => $slot->jam,
                'status'         => SessionStatus::Normal->value,
                'created_at'     => $now,
                'updated_at'     => $now,
            ])
            ->values()
            ->all();

        // A unique key on (id_jadwal_umum, hari) skips sessions that exist
        return $rows ? JadwalHarian::insertOrIgnore($rows) : 0;
    }

    /**
     * Mark a session Libur and cancel and refund its bookings (DPPL 4.4).
     */
    public function setLibur(int $idJadwalHarian): void
    {
        DB::transaction(function () use ($idJadwalHarian) {
            $session = $this->lockChangeable($idJadwalHarian);

            $session->update(['status' => SessionStatus::Libur, 'id_instruktur_pengganti' => null]);

            $bookings = $session->bookings()->where('status', ClassBookingStatus::Booked)->lockForUpdate()->get();
            foreach ($bookings as $booking) {
                $this->bookings->refundKelas($booking, $session, ClassBookingStatus::Libur);
            }
        });
    }

    /**
     * Name a substitute for a session, or pass null to go back to the
     * scheduled instructor.
     */
    public function setPengganti(int $idJadwalHarian, ?int $idPengganti): void
    {
        DB::transaction(function () use ($idJadwalHarian, $idPengganti) {
            $session = $this->lockChangeable($idJadwalHarian);

            if ($idPengganti !== null) {
                if ($idPengganti === (int) $session->id_instruktur) {
                    throw new BusinessRuleException('Instruktur pengganti harus berbeda dari instruktur jadwal.');
                }
                $this->assertFree($idPengganti, $session);
            }

            $session->update([
                'status'                  => $idPengganti === null ? SessionStatus::Normal : SessionStatus::Digantikan,
                'id_instruktur_pengganti' => $idPengganti,
            ]);

            // Whoever teaches after all is no longer on leave for this session
            $session->izin()
                ->where('id_instruktur', $session->teacherId())
                ->where('konfirmasi', LeaveStatus::Approved)
                ->update(['konfirmasi' => LeaveStatus::Rejected]);
        });
    }

    /**
     * Lock a session that is still open to change: not Libur, not past and
     * without attendance.
     */
    private function lockChangeable(int $idJadwalHarian): JadwalHarian
    {
        $session = $this->lock($idJadwalHarian);

        if ($session->status === SessionStatus::Libur) {
            throw new BusinessRuleException('Jadwal ini sudah diliburkan.', 409);
        }
        if ($session->hari->lt(Carbon::today())) {
            throw new BusinessRuleException('Jadwal yang sudah lewat tidak bisa diubah.');
        }
        if ($session->presensiInstruktur()->exists()
            || $session->bookings()->where('status', ClassBookingStatus::Attended)->exists()) {
            throw new BusinessRuleException('Presensi kelas ini sudah tercatat, jadi jadwalnya tidak bisa diubah.', 409);
        }

        return $session;
    }

    /**
     * Refuse a substitute who already teaches another session that overlaps.
     */
    private function assertFree(int $idInstruktur, JadwalHarian $session): void
    {
        $busy = JadwalHarian::onDate($session->hari)
            ->overlapping($session->jam)
            ->whereKeyNot($session->id_jadwal_harian)
            ->takingPlace()
            ->taughtBy($idInstruktur)
            ->exists();

        if ($busy) {
            throw new BusinessRuleException('Instruktur pengganti sudah mengajar kelas lain pada jam tersebut.');
        }
    }
}
