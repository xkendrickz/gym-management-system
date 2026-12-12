<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Support\Struk;
use Carbon\Carbon;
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

    /**
     * @return array{id_deposit_reguler:int, no_struk:string}
     */
    public function topUp(int $idMember, ?int $idPegawai, float $amount): array
    {
        return DB::transaction(function () use ($idMember, $idPegawai, $amount) {
            // Read the balance under a lock so two top-ups cannot both use it
            $member = DB::table('member')->where('id_member', $idMember)->lockForUpdate()->first();

            $before = (float) $member->sisa_deposit_reguler;
            $bonus  = $this->bonus($before, $amount);
            $after  = $before + $amount + $bonus;

            [$id, $noStruk] = Struk::insert('deposit_reguler', 'id_deposit_reguler', [
                'id_member'             => $idMember,
                'id_pegawai'            => $idPegawai,
                'tanggal'               => Carbon::today()->toDateString(),
                'deposit'               => $amount,
                'bonus'                 => $bonus,
                'total_deposit_reguler' => $after,
            ]);

            DB::table('member')->where('id_member', $idMember)->update(['sisa_deposit_reguler' => $after]);

            return ['id_deposit_reguler' => $id, 'no_struk' => $noStruk];
        });
    }

    /**
     * Buy a class package. A member may hold one usable package per class:
     * a new one is allowed once the old one is used up or expired (BR-10).
     *
     * @return array{id_deposit_paket:int, no_struk:string}
     */
    public function buyPaket(int $idMember, ?int $idPegawai, int $idKelas, int $sessionsPaid): array
    {
        return DB::transaction(function () use ($idMember, $idPegawai, $idKelas, $sessionsPaid) {
            DB::table('member')->where('id_member', $idMember)->lockForUpdate()->first();

            $today = Carbon::today();
            $usable = DB::table('deposit_paket')
                ->where('id_member', $idMember)
                ->where('id_kelas', $idKelas)
                ->where('jumlah_deposit_paket', '>', 0)
                ->where('berlaku_sampai', '>=', $today->toDateString())
                ->exists();

            if ($usable) {
                throw new BusinessRuleException('Member masih memiliki deposit aktif untuk kelas ini.');
            }

            $kelas = DB::table('kelas')->where('id_kelas', $idKelas)->first();
            $rules = config('gym.paket');

            [$id, $noStruk] = Struk::insert('deposit_paket', 'id_deposit_paket', [
                'id_member'            => $idMember,
                'id_pegawai'           => $idPegawai,
                'id_kelas'             => $idKelas,
                'tanggal'              => $today->toDateString(),
                'deposit'              => $sessionsPaid,
                'harga'                => $kelas->tarif * $sessionsPaid,
                'jumlah_deposit_paket' => $rules['sessions'][$sessionsPaid],
                'berlaku_sampai'       => $today->copy()
                    ->addMonthsNoOverflow($rules['valid_months'])
                    ->addDays($rules['valid_days'])
                    ->toDateString(),
            ]);

            return ['id_deposit_paket' => $id, 'no_struk' => $noStruk];
        });
    }

    /**
     * Usable packages of a member on a date, one row per package, with the class name.
     */
    public function usablePakets(int $idMember, ?string $onDate = null)
    {
        return DB::table('deposit_paket')
            ->join('kelas', 'deposit_paket.id_kelas', '=', 'kelas.id_kelas')
            ->where('deposit_paket.id_member', $idMember)
            ->where('deposit_paket.jumlah_deposit_paket', '>', 0)
            ->where('deposit_paket.berlaku_sampai', '>=', $onDate ?? Carbon::today()->toDateString())
            ->orderBy('deposit_paket.berlaku_sampai')
            ->select(
                'deposit_paket.id_deposit_paket',
                'deposit_paket.id_kelas',
                'kelas.nama_kelas',
                'deposit_paket.jumlah_deposit_paket',
                'deposit_paket.berlaku_sampai'
            )
            ->get();
    }
}
