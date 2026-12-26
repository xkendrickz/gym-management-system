<?php

namespace App\Services;

use App\Enums\MemberStatus;
use App\Models\Aktivasi;
use App\Models\Member;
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
     */
    public function activate(int $idMember, ?int $idPegawai): Aktivasi
    {
        return DB::transaction(function () use ($idMember, $idPegawai) {
            $member = Member::lockForUpdate()->findOrFail($idMember);

            $today = Carbon::today();
            $start = $member->masa_aktif?->gte($today) ? $member->masa_aktif : $today;
            $masaAktif = $start->copy()->addMonthsNoOverflow(config('gym.membership.months'));

            $aktivasi = Struk::create(Aktivasi::class, [
                'id_member'        => $idMember,
                'id_pegawai'       => $idPegawai,
                'tanggal_aktivasi' => Carbon::now()->toDateTimeString(),
                'harga'            => config('gym.membership.price'),
                'masa_aktif'       => $masaAktif,
            ]);

            $member->update(['status' => MemberStatus::Active, 'masa_aktif' => $masaAktif]);

            return $aktivasi;
        });
    }

    /**
     * Set when a membership ends, or null for a member who has none, after
     * an activation was voided. Call inside a transaction.
     */
    public function setMasaAktif(Member $member, ?CarbonInterface $masaAktif): void
    {
        $member->update([
            'masa_aktif' => $masaAktif,
            'status'     => $masaAktif?->gte(Carbon::today()) ? MemberStatus::Active : MemberStatus::Inactive,
        ]);
    }

    /**
     * Deactivate members whose membership ended before today (FR-EXP-01).
     * A member stays active through the last day of masa_aktif.
     *
     * @return int the number of members deactivated
     */
    public function expire(?CarbonInterface $today = null): int
    {
        return Member::where('status', MemberStatus::Active)
            ->whereNotNull('masa_aktif')
            ->where('masa_aktif', '<', ($today ?? Carbon::today())->toDateString())
            ->update(['status' => MemberStatus::Inactive]);
    }

    /**
     * Whether a member may use the gym on a date.
     */
    public function isActiveOn(Member $member, CarbonInterface|string $date): bool
    {
        return $member->status === MemberStatus::Active
            && $member->masa_aktif !== null
            && $member->masa_aktif->gte(Carbon::parse($date)->startOfDay());
    }
}
