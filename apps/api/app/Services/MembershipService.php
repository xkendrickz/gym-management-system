<?php

namespace App\Services;

use App\Support\Struk;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Owns every change of member.status and member.masa_aktif (FR-MEM, FR-EXP).
 */
class MembershipService
{
    /**
     * Pay for a membership period. An early renewal extends from the current
     * masa_aktif, so the member keeps the days already paid for (BR-02).
     *
     * @return array{id_aktivasi:int, no_struk:string, masa_aktif:string}
     */
    public function activate(int $idMember, ?int $idPegawai): array
    {
        return DB::transaction(function () use ($idMember, $idPegawai) {
            $member = DB::table('member')->where('id_member', $idMember)->lockForUpdate()->first();

            $today = Carbon::today();
            $start = $member->masa_aktif && Carbon::parse($member->masa_aktif)->gte($today)
                ? Carbon::parse($member->masa_aktif)
                : $today;
            $masaAktif = $start->copy()->addMonthsNoOverflow(config('gym.membership.months'))->toDateString();

            [$id, $noStruk] = Struk::insert('aktivasi', 'id_aktivasi', [
                'id_member'        => $idMember,
                'id_pegawai'       => $idPegawai,
                'tanggal_aktivasi' => Carbon::now()->toDateTimeString(),
                'harga'            => config('gym.membership.price'),
                'masa_aktif'       => $masaAktif,
            ]);

            DB::table('member')->where('id_member', $idMember)->update([
                'status'     => 1,
                'masa_aktif' => $masaAktif,
            ]);

            return ['id_aktivasi' => $id, 'no_struk' => $noStruk, 'masa_aktif' => $masaAktif];
        });
    }

    /**
     * Deactivate members whose membership ended before today (FR-EXP-01).
     * A member stays active through the last day of masa_aktif.
     *
     * @return int the number of members deactivated
     */
    public function expire(?CarbonInterface $today = null): int
    {
        $today = ($today ?? Carbon::today())->toDateString();

        return DB::table('member')
            ->where('status', 1)
            ->whereNotNull('masa_aktif')
            ->where('masa_aktif', '<', $today)
            ->update(['status' => 0]);
    }

    /**
     * Whether a member (a member row) may use the gym on a date.
     */
    public function isActiveOn(object $member, CarbonInterface|string $date): bool
    {
        if ((int) $member->status !== 1 || empty($member->masa_aktif)) {
            return false;
        }

        return Carbon::parse($member->masa_aktif)->gte(Carbon::parse($date)->startOfDay());
    }
}
