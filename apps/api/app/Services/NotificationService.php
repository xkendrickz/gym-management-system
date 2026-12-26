<?php

namespace App\Services;

use App\Enums\PaymentType;
use App\Enums\SessionStatus;
use App\Models\Aktivasi;
use App\Models\BookingKelas;
use App\Models\DepositKelas;
use App\Models\DepositReguler;
use App\Models\Instruktur;
use App\Models\JadwalHarian;
use App\Models\Member;
use App\Notifications\Pemberitahuan;
use App\Support\Rupiah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Tells members and instructors inside the app what the MO changed for them
 * (FR-NOT-01, BR-31). Called inside the transaction that makes the change,
 * so a notice exists only when the change does.
 */
class NotificationService
{
    /**
     * A session became Libur and its bookings were refunded. $idIzin is the
     * instructor whose leave caused it: they hear the decision instead.
     *
     * @param  Collection<int, BookingKelas>  $bookings  the refunded bookings, with their member
     */
    public function sessionCancelled(JadwalHarian $session, int $idTeacher, Collection $bookings, ?int $idIzin): void
    {
        $kelas = $this->describe($session);

        foreach ($bookings as $booking) {
            $booking->member?->notify(new Pemberitahuan('Kelas diliburkan', "{$kelas} diliburkan. " . (
                $booking->jenis === PaymentType::Paket
                    ? '1 sesi kembali ke paket kelas Anda.'
                    : Rupiah::format($booking->harga) . ' kembali ke deposit reguler Anda.'
            )));
        }

        if ($idTeacher !== $idIzin) {
            Instruktur::find($idTeacher)?->notify(new Pemberitahuan('Kelas diliburkan', "{$kelas} diliburkan. Anda tidak perlu mengajar."));
        }
    }

    /**
     * Someone else teaches a session: a substitute, or the scheduled
     * instructor again.
     *
     * @param  Collection<int, Member>  $members  who booked it
     */
    public function teacherChanged(JadwalHarian $session, int $idBefore, Collection $members, ?int $idIzin): void
    {
        $kelas = $this->describe($session);
        $before = Instruktur::withTrashed()->find($idBefore);
        $now = Instruktur::withTrashed()->find($session->teacherId());
        $namaBefore = $before->nama_instruktur ?? 'instruktur lain';
        $namaNow = $now->nama_instruktur ?? 'instruktur lain';

        Notification::send($members, new Pemberitahuan(
            'Instruktur diganti',
            "{$kelas} diajar {$namaNow}, bukan {$namaBefore}. Booking Anda tetap berlaku.",
        ));

        $now?->notify($session->status === SessionStatus::Digantikan
            ? new Pemberitahuan('Anda menjadi pengganti', "Anda menggantikan {$session->instruktur->nama_instruktur} di {$kelas}.")
            : new Pemberitahuan('Anda kembali mengajar', "Anda mengajar {$kelas} seperti jadwal semula."));

        if ($idBefore !== $idIzin) {
            $before?->notify(new Pemberitahuan('Anda tidak jadi mengajar', "{$kelas} diajar {$namaNow}."));
        }
    }

    /**
     * The MO decided an instructor's leave request.
     */
    public function leaveDecided(int $idInstruktur, JadwalHarian $session, bool $approved): void
    {
        $kelas = $this->describe($session);
        $pengganti = $session->status === SessionStatus::Digantikan ? $session->pengganti?->nama_instruktur : null;

        Instruktur::find($idInstruktur)?->notify(match (true) {
            !$approved           => new Pemberitahuan('Izin ditolak', "Izin Anda untuk {$kelas} ditolak. Anda tetap mengajar."),
            $pengganti !== null  => new Pemberitahuan('Izin disetujui', "Izin Anda untuk {$kelas} disetujui. {$pengganti} menggantikan Anda."),
            default              => new Pemberitahuan('Izin disetujui', "Izin Anda untuk {$kelas} disetujui. Kelasnya diliburkan."),
        });
    }

    /**
     * The MO approved voiding one of the member's transactions.
     */
    public function transactionVoided(Aktivasi|DepositReguler|DepositKelas $transaksi, Member $member): void
    {
        $struk = "(struk {$transaksi->no_struk}) dibatalkan.";

        $member->notify(new Pemberitahuan('Transaksi dibatalkan', match (true) {
            $transaksi instanceof DepositReguler => 'Deposit reguler ' . Rupiah::format($transaksi->deposit) . " {$struk} Deposit Anda sekarang "
                . Rupiah::format($member->sisa_deposit_reguler) . '.',
            $transaksi instanceof DepositKelas   => "Paket kelas {$transaksi->kelas->nama_kelas} {$struk} Sesinya tidak bisa dipakai lagi.",
            $transaksi instanceof Aktivasi       => "Aktivasi {$struk} " . ($member->masa_aktif
                ? 'Masa aktif Anda sampai ' . $member->masa_aktif->locale('id')->translatedFormat('j M Y') . '. Booking setelah tanggal itu ikut batal.'
                : 'Keanggotaan Anda tidak aktif dan booking Anda ikut batal.'),
        }));
    }

    /**
     * "Yoga Senin, 28 Des pukul 17:00".
     */
    private function describe(JadwalHarian $session): string
    {
        return $session->kelas->nama_kelas . ' ' . $session->startsAt()->locale('id')->translatedFormat('l, j M') . ' pukul ' . substr($session->jam, 0, 5);
    }
}
