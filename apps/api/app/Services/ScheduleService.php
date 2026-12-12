<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Daily sessions (jadwal_harian): generation, Libur and substitutes (FR-SCH).
 */
class ScheduleService
{
    // jadwal_harian.status
    public const NORMAL = 0;
    public const LIBUR = 1;
    public const DIGANTIKAN = 2;

    public const LABELS = [self::NORMAL => null, self::LIBUR => 'Libur', self::DIGANTIKAN => 'Digantikan'];

    private const DAYS = [
        'monday'    => Carbon::MONDAY,
        'tuesday'   => Carbon::TUESDAY,
        'wednesday' => Carbon::WEDNESDAY,
        'thursday'  => Carbon::THURSDAY,
        'friday'    => Carbon::FRIDAY,
        'saturday'  => Carbon::SATURDAY,
        'sunday'    => Carbon::SUNDAY,
    ];

    public function __construct(private BookingService $bookings)
    {
    }

    /**
     * A session with its weekly slot, class and instructor ids.
     */
    public function find(int $idJadwalHarian): ?object
    {
        return DB::table('jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->join('kelas', 'jadwal_umum.id_kelas', '=', 'kelas.id_kelas')
            ->where('jadwal_harian.id_jadwal_harian', $idJadwalHarian)
            ->select(
                'jadwal_harian.*',
                'jadwal_umum.jam',
                'jadwal_umum.id_instruktur',
                'jadwal_umum.id_kelas',
                'kelas.tarif',
                'kelas.nama_kelas'
            )
            ->first();
    }

    /**
     * The instructor who teaches a session: the substitute when it is Digantikan.
     */
    public static function teacher(object $session): int
    {
        return (int) $session->status === self::DIGANTIKAN && $session->id_instruktur_pengganti
            ? (int) $session->id_instruktur_pengganti
            : (int) $session->id_instruktur;
    }

    public static function startsAt(object $session): Carbon
    {
        return Carbon::parse(Carbon::parse($session->hari)->toDateString() . ' ' . $session->jam);
    }

    /**
     * SQL for the instructor who teaches a session, for queries that join
     * jadwal_harian and jadwal_umum.
     */
    public static function teacherSql(): string
    {
        return 'CASE WHEN jadwal_harian.status = ' . self::DIGANTIKAN
            . ' AND jadwal_harian.id_instruktur_pengganti IS NOT NULL'
            . ' THEN jadwal_harian.id_instruktur_pengganti ELSE jadwal_umum.id_instruktur END';
    }

    /**
     * Create the sessions of the next seven days after $from, one per weekly
     * slot. Sessions that already exist are skipped, so running it twice adds
     * nothing (BR-24).
     *
     * @return int the number of sessions created
     */
    public function generateWeek(?CarbonInterface $from = null): int
    {
        $from = Carbon::parse($from ?? Carbon::today())->startOfDay();
        $rows = [];

        foreach (DB::table('jadwal_umum')->whereNull('deleted_at')->get() as $slot) {
            $day = self::DAYS[strtolower($slot->hari)] ?? null;
            if ($day === null) {
                continue;
            }
            $rows[] = [
                'id_jadwal_umum' => $slot->id_jadwal_umum,
                'hari'           => $from->copy()->next($day)->toDateString(),
                'status'         => self::NORMAL,
                'created_at'     => Carbon::now(),
                'updated_at'     => Carbon::now(),
            ];
        }

        return $rows ? DB::table('jadwal_harian')->insertOrIgnore($rows) : 0;
    }

    /**
     * Mark a session Libur and cancel and refund its bookings (DPPL 4.4).
     */
    public function setLibur(int $idJadwalHarian): void
    {
        DB::transaction(function () use ($idJadwalHarian) {
            DB::table('jadwal_harian')->where('id_jadwal_harian', $idJadwalHarian)->lockForUpdate()->first();
            $session = $this->find($idJadwalHarian);

            if ((int) $session->status === self::LIBUR) {
                throw new BusinessRuleException('Jadwal ini sudah diliburkan.', 409);
            }
            if (Carbon::parse($session->hari)->lt(Carbon::today())) {
                throw new BusinessRuleException('Jadwal yang sudah lewat tidak bisa diubah.');
            }

            DB::table('jadwal_harian')->where('id_jadwal_harian', $idJadwalHarian)->update([
                'status'                  => self::LIBUR,
                'id_instruktur_pengganti' => null,
                'updated_at'              => Carbon::now(),
            ]);

            $bookings = DB::table('booking_kelas')
                ->where('id_jadwal_harian', $idJadwalHarian)
                ->where('status', BookingService::KELAS_BOOKED)
                ->lockForUpdate()
                ->get();

            foreach ($bookings as $booking) {
                $this->bookings->refundKelas($booking, $session, BookingService::KELAS_LIBUR);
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
            DB::table('jadwal_harian')->where('id_jadwal_harian', $idJadwalHarian)->lockForUpdate()->first();
            $session = $this->find($idJadwalHarian);

            if ((int) $session->status === self::LIBUR) {
                throw new BusinessRuleException('Jadwal ini sudah diliburkan.', 409);
            }
            if (Carbon::parse($session->hari)->lt(Carbon::today())) {
                throw new BusinessRuleException('Jadwal yang sudah lewat tidak bisa diubah.');
            }

            if ($idPengganti !== null) {
                if ($idPengganti === (int) $session->id_instruktur) {
                    throw new BusinessRuleException('Instruktur pengganti harus berbeda dari instruktur jadwal.');
                }
                $this->assertFree($idPengganti, $session);
            }

            DB::table('jadwal_harian')->where('id_jadwal_harian', $idJadwalHarian)->update([
                'status'                  => $idPengganti === null ? self::NORMAL : self::DIGANTIKAN,
                'id_instruktur_pengganti' => $idPengganti,
                'updated_at'              => Carbon::now(),
            ]);
        });
    }

    /**
     * Refuse a substitute who already teaches another session at that time.
     */
    private function assertFree(int $idInstruktur, object $session): void
    {
        $busy = DB::table('jadwal_harian')
            ->join('jadwal_umum', 'jadwal_harian.id_jadwal_umum', '=', 'jadwal_umum.id_jadwal_umum')
            ->where('jadwal_harian.hari', Carbon::parse($session->hari)->toDateString())
            ->where('jadwal_umum.jam', $session->jam)
            ->where('jadwal_harian.id_jadwal_harian', '!=', $session->id_jadwal_harian)
            ->where('jadwal_harian.status', '!=', self::LIBUR)
            ->whereRaw(self::teacherSql() . ' = ?', [$idInstruktur])
            ->exists();

        if ($busy) {
            throw new BusinessRuleException('Instruktur pengganti sudah mengajar kelas lain pada jam tersebut.');
        }
    }
}
