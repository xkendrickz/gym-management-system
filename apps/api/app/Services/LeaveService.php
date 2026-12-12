<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Instructor leave requests (FR-LEV, DPPL 4.2).
 */
class LeaveService
{
    // izin.konfirmasi
    public const PENDING = 0;
    public const APPROVED = 1;
    public const REJECTED = 2;

    public function __construct(private ScheduleService $schedule)
    {
    }

    /**
     * An instructor asks leave for a session they teach, at least one day
     * before it (H-1). The date is taken from the session.
     */
    public function request(int $idInstruktur, int $idJadwalHarian, string $detail): int
    {
        return DB::transaction(function () use ($idInstruktur, $idJadwalHarian, $detail) {
            DB::table('jadwal_harian')->where('id_jadwal_harian', $idJadwalHarian)->lockForUpdate()->first();
            $session = $this->schedule->find($idJadwalHarian);

            if (ScheduleService::teacher($session) !== $idInstruktur) {
                throw new BusinessRuleException('Anda bukan instruktur kelas ini.', 403);
            }
            if (!Carbon::parse($session->hari)->gt(Carbon::today())) {
                throw new BusinessRuleException('Izin hanya bisa diajukan paling lambat H-1.');
            }
            if ((int) $session->status === ScheduleService::LIBUR) {
                throw new BusinessRuleException('Jadwal ini sudah diliburkan.', 409);
            }

            $open = DB::table('izin')
                ->where('id_jadwal_harian', $idJadwalHarian)
                ->where('id_instruktur', $idInstruktur)
                ->whereIn('konfirmasi', [self::PENDING, self::APPROVED])
                ->exists();
            if ($open) {
                throw new BusinessRuleException('Izin untuk jadwal ini sudah diajukan.', 409);
            }

            return DB::table('izin')->insertGetId([
                'id_instruktur'    => $idInstruktur,
                'id_jadwal_harian' => $idJadwalHarian,
                'detail_izin'      => $detail,
                'tanggal_izin'     => Carbon::parse($session->hari)->toDateString(),
                'konfirmasi'       => self::PENDING,
                'created_at'       => Carbon::now(),
                'updated_at'       => Carbon::now(),
            ], 'id_izin');
        });
    }

    /**
     * The MO decides a pending request. Approval with a substitute makes the
     * session Digantikan; approval without one makes it Libur and refunds its
     * bookings. A decision is final.
     */
    public function decide(int $idIzin, int $konfirmasi, ?int $idPegawai, ?int $idPengganti = null): void
    {
        DB::transaction(function () use ($idIzin, $konfirmasi, $idPegawai, $idPengganti) {
            $izin = DB::table('izin')->where('id_izin', $idIzin)->lockForUpdate()->first();

            if ((int) $izin->konfirmasi !== self::PENDING) {
                throw new BusinessRuleException('Izin ini sudah diputuskan.', 409);
            }

            if ($konfirmasi === self::APPROVED) {
                if ($idPengganti !== null) {
                    $this->schedule->setPengganti((int) $izin->id_jadwal_harian, $idPengganti);
                } else {
                    $this->schedule->setLibur((int) $izin->id_jadwal_harian);
                }
            }

            DB::table('izin')->where('id_izin', $idIzin)->update([
                'konfirmasi' => $konfirmasi,
                'decided_by' => $idPegawai,
                'decided_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        });
    }
}
