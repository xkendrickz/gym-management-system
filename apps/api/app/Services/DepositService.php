<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\DepositKelas;
use App\Models\DepositReguler;
use App\Models\Kelas;
use App\Models\Member;
use App\Support\Struk;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Regular top-ups and class packages (FR-DEP).
 */
class DepositService
{
    /**
     * The bonus for a top-up, given the balance before it (BR-06).
     */
    public function bonus(float $balanceBefore, float $amount): float
    {
        $rules = config('gym.deposit_reguler');
        if ($balanceBefore < $rules['bonus_min_balance']) {
            return 0;
        }

        return floor($amount / $rules['bonus_step']) * $rules['bonus_per_step'];
    }

    public function topUp(int $idMember, ?int $idPegawai, float $amount): DepositReguler
    {
        return DB::transaction(function () use ($idMember, $idPegawai, $amount) {
            // Read the balance under a lock so two top-ups cannot both use it
            $member = Member::lockForUpdate()->findOrFail($idMember);

            $before = $member->sisa_deposit_reguler;
            $bonus  = $this->bonus($before, $amount);
            $after  = $before + $amount + $bonus;

            $deposit = Struk::create(DepositReguler::class, [
                'id_member'             => $idMember,
                'id_pegawai'            => $idPegawai,
                'tanggal'               => Carbon::today()->toDateString(),
                'deposit'               => $amount,
                'bonus'                 => $bonus,
                'total_deposit_reguler' => $after,
            ]);

            $member->update(['sisa_deposit_reguler' => $after]);

            return $deposit;
        });
    }

    /**
     * Buy a class package. A member may hold one usable package per class:
     * a new one is allowed once the old one is used up or expired (BR-10).
     */
    public function buyPaket(int $idMember, ?int $idPegawai, int $idKelas, int $sessionsPaid): DepositKelas
    {
        return DB::transaction(function () use ($idMember, $idPegawai, $idKelas, $sessionsPaid) {
            Member::lockForUpdate()->findOrFail($idMember);

            $usable = DepositKelas::usable()->where('id_member', $idMember)->where('id_kelas', $idKelas)->exists();
            if ($usable) {
                throw new BusinessRuleException('Member masih memiliki deposit aktif untuk kelas ini.');
            }

            $kelas = Kelas::findOrFail($idKelas);
            $rules = config('gym.paket');
            $today = Carbon::today();

            return Struk::create(DepositKelas::class, [
                'id_member'            => $idMember,
                'id_pegawai'           => $idPegawai,
                'id_kelas'             => $idKelas,
                'tanggal'              => $today->toDateString(),
                'deposit'              => $sessionsPaid,
                'harga'                => $kelas->tarif * $sessionsPaid,
                'jumlah_deposit_paket' => $rules['sessions'][$sessionsPaid],
                'berlaku_sampai'       => $today->copy()
                    ->addMonthsNoOverflow($rules['valid_months'])
                    ->addDays($rules['valid_days']),
            ]);
        });
    }

    /**
     * Usable packages of a member on a date, the one that expires first first,
     * with their class.
     *
     * @return Collection<int, DepositKelas>
     */
    public function usablePakets(int $idMember, ?string $onDate = null): Collection
    {
        return DepositKelas::usable($onDate)
            ->with('kelas')
            ->where('id_member', $idMember)
            ->orderBy('berlaku_sampai')
            ->get();
    }
}
