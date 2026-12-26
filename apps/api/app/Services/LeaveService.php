<?php

namespace App\Services;

use App\Enums\LeaveStatus;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Izin;
use App\Models\JadwalHarian;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Instructor leave requests (FR-LEV, DPPL 4.2).
 */
class LeaveService
{
    public function __construct(private ScheduleService $schedule, private NotificationService $notifications) {}

    /**
     * An instructor asks leave for a session they teach, at least one day
     * before it (H-1). The date is taken from the session.
     */
    public function request(int $idInstruktur, int $idJadwalHarian, string $detail): Izin
    {
        return DB::transaction(function () use ($idInstruktur, $idJadwalHarian, $detail) {
            $session = $this->schedule->lock($idJadwalHarian);

            if ($session->teacherId() !== $idInstruktur) {
                throw new BusinessRuleException('Anda bukan instruktur kelas ini.', 403);
            }
            if (!$session->hari->gt(Carbon::today())) {
                throw new BusinessRuleException('Izin hanya bisa diajukan paling lambat H-1.');
            }
            if ($session->status === SessionStatus::Libur) {
                throw new BusinessRuleException('Jadwal ini sudah diliburkan.', 409);
            }

            $open = $session->izin()
                ->where('id_instruktur', $idInstruktur)
                ->whereIn('konfirmasi', [LeaveStatus::Pending, LeaveStatus::Approved])
                ->exists();
            if ($open) {
                throw new BusinessRuleException('Izin untuk jadwal ini sudah diajukan.', 409);
            }

            return Izin::create([
                'id_instruktur'    => $idInstruktur,
                'id_jadwal_harian' => $idJadwalHarian,
                'detail_izin'      => $detail,
                'tanggal_izin'     => $session->hari->toDateString(),
                'konfirmasi'       => LeaveStatus::Pending,
            ]);
        });
    }

    /**
     * The MO decides a pending request. Approval with a substitute makes the
     * session Digantikan; approval without one makes it Libur and refunds its
     * bookings, or leaves it as it is when it already was Libur. A decision is
     * final.
     */
    public function decide(int $idIzin, LeaveStatus $konfirmasi, ?int $idPegawai, ?int $idPengganti = null): Izin
    {
        return DB::transaction(function () use ($idIzin, $konfirmasi, $idPegawai, $idPengganti) {
            $izin = Izin::lockForUpdate()->findOrFail($idIzin);

            if ($izin->konfirmasi !== LeaveStatus::Pending) {
                throw new BusinessRuleException('Izin ini sudah diputuskan.', 409);
            }

            if ($konfirmasi === LeaveStatus::Approved) {
                if ($idPengganti === (int) $izin->id_instruktur) {
                    throw new BusinessRuleException('Instruktur yang izin tidak bisa menjadi penggantinya sendiri.');
                }
                if ($idPengganti !== null) {
                    $this->schedule->setPengganti((int) $izin->id_jadwal_harian, $idPengganti, (int) $izin->id_instruktur);
                } elseif ($this->schedule->lock((int) $izin->id_jadwal_harian)->status !== SessionStatus::Libur) {
                    $this->schedule->setLibur((int) $izin->id_jadwal_harian, (int) $izin->id_instruktur);
                }
            }

            $izin->update([
                'konfirmasi' => $konfirmasi,
                'decided_by' => $idPegawai,
                'decided_at' => Carbon::now(),
            ]);
            $this->notifications->leaveDecided(
                (int) $izin->id_instruktur,
                JadwalHarian::withDetails()->findOrFail($izin->id_jadwal_harian),
                $konfirmasi === LeaveStatus::Approved,
            );

            return $izin;
        });
    }
}
