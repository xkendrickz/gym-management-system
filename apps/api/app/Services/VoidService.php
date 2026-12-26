<?php

namespace App\Services;

use App\Enums\ClassBookingStatus;
use App\Enums\TransactionType;
use App\Enums\VoidStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Aktivasi;
use App\Models\DepositKelas;
use App\Models\DepositReguler;
use App\Models\Member;
use App\Models\Pembatalan;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Voiding a mistaken transaction: the kasir asks with a reason and the MO
 * decides (FR-DEP-04, FR-DEP-05, BR-28). The row stays, marked
 * dibatalkan_pada, and no longer counts as revenue.
 */
class VoidService
{
    public function __construct(
        private MembershipService $membership,
        private BookingService $bookings,
        private NotificationService $notifications,
    ) {}

    public function request(TransactionType $jenis, int $idTransaksi, string $alasan, int $idPegawai): Pembatalan
    {
        return DB::transaction(function () use ($jenis, $idTransaksi, $alasan, $idPegawai) {
            $transaksi = $this->lock($jenis, $idTransaksi)
                ?? throw new BusinessRuleException('Transaksi tidak ditemukan.', 404);

            if ($transaksi->dibatalkan_pada !== null) {
                throw new BusinessRuleException('Transaksi ini sudah dibatalkan.', 409);
            }
            $pending = Pembatalan::where('jenis', $jenis)
                ->where('id_transaksi', $idTransaksi)
                ->where('status', VoidStatus::Pending)
                ->exists();
            if ($pending) {
                throw new BusinessRuleException('Pembatalan transaksi ini sudah diajukan dan menunggu MO.', 409);
            }

            return Pembatalan::create([
                'jenis'        => $jenis,
                'id_transaksi' => $idTransaksi,
                'alasan'       => $alasan,
                'status'       => VoidStatus::Pending,
                'requested_by' => $idPegawai,
            ]);
        });
    }

    /**
     * The MO decides a pending request, once. Approval undoes what the
     * transaction gave the member, or refuses when they already used it.
     */
    public function decide(int $idPembatalan, VoidStatus $status, int $idPegawai): Pembatalan
    {
        return DB::transaction(function () use ($idPembatalan, $status, $idPegawai) {
            $pembatalan = Pembatalan::lockForUpdate()->findOrFail($idPembatalan);
            if ($pembatalan->status !== VoidStatus::Pending) {
                throw new BusinessRuleException('Pembatalan ini sudah diputuskan.', 409);
            }

            if ($status === VoidStatus::Approved) {
                $transaksi = $this->lock($pembatalan->jenis, (int) $pembatalan->id_transaksi)
                    ?? throw new BusinessRuleException('Transaksi tidak ditemukan.', 404);
                // The transaction's member may have been deleted since
                $member = Member::withTrashed()->lockForUpdate()->findOrFail($transaksi->id_member);

                match (true) {
                    $transaksi instanceof DepositReguler => $this->undoTopUp($transaksi, $member),
                    $transaksi instanceof DepositKelas   => $this->assertPaketUnused($transaksi),
                    $transaksi instanceof Aktivasi       => $this->undoActivation($transaksi, $member),
                };
                $transaksi->update(['dibatalkan_pada' => Carbon::now()]);
                $this->notifications->transactionVoided($transaksi, $member->refresh());
            }

            $pembatalan->update([
                'status'     => $status,
                'decided_by' => $idPegawai,
                'decided_at' => Carbon::now(),
            ]);

            return $pembatalan;
        });
    }

    private function lock(TransactionType $jenis, int $id): Aktivasi|DepositReguler|DepositKelas|null
    {
        return match ($jenis) {
            TransactionType::Aktivasi       => Aktivasi::lockForUpdate()->find($id),
            TransactionType::DepositReguler => DepositReguler::lockForUpdate()->find($id),
            TransactionType::DepositKelas   => DepositKelas::lockForUpdate()->find($id),
        };
    }

    /**
     * Take the top-up and its bonus off the balance.
     */
    private function undoTopUp(DepositReguler $deposit, Member $member): void
    {
        $amount = $deposit->deposit + $deposit->bonus;
        if ($member->sisa_deposit_reguler < $amount) {
            throw new BusinessRuleException(
                'Saldo member ' . Rupiah::format($member->sisa_deposit_reguler) . ', kurang dari ' . Rupiah::format($amount)
                . ' yang harus ditarik. Minta kasir mencatat deposit yang benar dulu, lalu setujui pembatalan ini.',
                409,
            );
        }

        $member->decrement('sisa_deposit_reguler', $amount);
    }

    /**
     * A package that pays for a class can't be voided: cancel the booking
     * first. Unused, it stops counting as soon as it is marked.
     */
    private function assertPaketUnused(DepositKelas $paket): void
    {
        if ($paket->bookings()->whereIn('status', ClassBookingStatus::holdingPlace())->exists()) {
            throw new BusinessRuleException('Paket ini sudah dipakai untuk booking kelas, jadi tidak bisa dibatalkan.', 409);
        }
    }

    /**
     * Go back to the masa aktif before this activation, and cancel the
     * bookings that fall after it. Only the latest one can be undone, since
     * a later one extends it.
     */
    private function undoActivation(Aktivasi $aktivasi, Member $member): void
    {
        $others = Aktivasi::where('id_member', $member->id_member)
            ->whereKeyNot($aktivasi->id_aktivasi)
            ->whereNull('dibatalkan_pada');
        if ((clone $others)->where('id_aktivasi', '>', $aktivasi->id_aktivasi)->exists()) {
            throw new BusinessRuleException('Member punya aktivasi yang lebih baru. Batalkan yang terbaru dulu.', 409);
        }

        $before = $others->orderByDesc('id_aktivasi')->first()?->masa_aktif;
        $this->membership->setMasaAktif($member, $before);
        $this->bookings->cancelUpcoming($member, $before);
    }
}
