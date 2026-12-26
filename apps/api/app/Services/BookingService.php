<?php

namespace App\Services;

use App\Enums\ClassBookingStatus;
use App\Enums\GymBookingStatus;
use App\Enums\PaymentType;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\BookingGym;
use App\Models\BookingKelas;
use App\Models\DepositKelas;
use App\Models\JadwalHarian;
use App\Models\Member;
use App\Support\Struk;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gym and class bookings (FR-BKG).
 */
class BookingService
{
    public function __construct(private MembershipService $membership) {}

    /**
     * Normalise a slot to the H:i:s form stored, or null when it is not one
     * of the gym's slots (BR-11).
     */
    public function gymSlot(string $slot): ?string
    {
        try {
            $normalised = Carbon::createFromFormat(strlen($slot) === 5 ? 'H:i' : 'H:i:s', $slot)->format('H:i:s');
        } catch (\Throwable) {
            return null;
        }

        return in_array($normalised, config('gym.gym.slots'), true) ? $normalised : null;
    }

    /**
     * Book a gym slot inside one transaction that locks the member, so two
     * requests cannot both pass the capacity and once-a-day checks. The kasir
     * can also book a slot that is running, for a member at the desk.
     */
    public function bookGym(int $idMember, string $tanggal, string $slot, ?int $idPegawai = null): BookingGym
    {
        $slotTime = $this->gymSlot($slot);
        if ($slotTime === null) {
            throw new BusinessRuleException('Slot waktu tidak tersedia.');
        }

        $date = Carbon::parse($tanggal)->startOfDay();
        if ($date->lt(Carbon::today())) {
            throw new BusinessRuleException('Tanggal booking sudah lewat.');
        }
        $this->assertWithinHorizon($date);
        if ($this->slotClosed($date->toDateString(), $slotTime, $idPegawai !== null)) {
            throw new BusinessRuleException($idPegawai === null ? 'Slot waktu ini sudah dimulai.' : 'Slot waktu ini sudah selesai.');
        }

        return DB::transaction(function () use ($idMember, $date, $slotTime, $idPegawai) {
            $member = Member::lockForUpdate()->findOrFail($idMember);

            if (!$this->membership->isActiveOn($member, $date)) {
                throw new BusinessRuleException('Member tidak aktif pada tanggal tersebut.');
            }

            $active = fn () => BookingGym::where('tanggal', $date->toDateString())
                ->where('status', '!=', GymBookingStatus::Cancelled);

            if ($active()->where('id_member', $idMember)->exists()) {
                throw new BusinessRuleException('Member sudah booking gym pada tanggal ini.');
            }

            // Serialise bookings of this slot so two members cannot both take the last place
            $this->lockKey("gym|{$date->toDateString()}|{$slotTime}");
            if ($active()->where('slot_waktu', $slotTime)->count() >= config('gym.gym.capacity')) {
                throw new BusinessRuleException('Slot gym ini sudah penuh.');
            }

            return BookingGym::create([
                'id_member'  => $idMember,
                'tanggal'    => $date,
                'slot_waktu' => $slotTime,
                'status'     => GymBookingStatus::Booked,
                'id_pegawai' => $idPegawai,
            ])->refresh();
        });
    }

    /**
     * A slot closes for booking when it starts, and for a walk-in the kasir
     * books when it ends.
     */
    private function slotClosed(string $tanggal, string $slot, bool $byKasir): bool
    {
        $closes = Carbon::parse("{$tanggal} {$slot}");
        if ($byKasir) {
            $closes->addMinutes((int) config('gym.gym.slot_duration'));
        }

        return $closes->lte(Carbon::now());
    }

    /**
     * Bookings open at most gym.booking.days_ahead days ahead (Q-4).
     */
    private function assertWithinHorizon(Carbon $date): void
    {
        $days = (int) config('gym.booking.days_ahead');
        if (!$this->withinHorizon($date)) {
            throw new BusinessRuleException("Booking hanya bisa dilakukan paling lama {$days} hari sebelumnya.");
        }
    }

    private function withinHorizon(Carbon $date): bool
    {
        return $date->copy()->startOfDay()->lte(Carbon::today()->addDays((int) config('gym.booking.days_ahead')));
    }

    /**
     * The gym slots of a day with how many places are taken (BR-11, BR-12),
     * and whether the member, or the kasir for them, can book each.
     *
     * @return list<array{slot_waktu: string, terisi: int, kapasitas: int, tersedia: bool}>
     */
    public function gymSlots(string $tanggal, bool $byKasir = false): array
    {
        $date = Carbon::parse($tanggal)->toDateString();
        $taken = BookingGym::where('tanggal', $date)
            ->where('status', '!=', GymBookingStatus::Cancelled)
            ->groupBy('slot_waktu')
            ->selectRaw('slot_waktu, COUNT(*) as terisi')
            ->toBase()
            ->pluck('terisi', 'slot_waktu');
        $capacity = (int) config('gym.gym.capacity');
        $open = $this->withinHorizon(Carbon::parse($date));

        $slots = [];
        foreach (config('gym.gym.slots') as $slot) {
            $terisi = (int) ($taken[$slot] ?? 0);
            $closed = $this->slotClosed($date, $slot, $byKasir);

            $slots[] = [
                'slot_waktu' => (string) $slot,
                'terisi'     => $terisi,
                'kapasitas'  => $capacity,
                'tersedia'   => $open && !$closed && $terisi < $capacity,
            ];
        }

        return $slots;
    }

    /**
     * Cancel a gym booking until H-1. The row stays with status cancelled.
     */
    public function cancelGym(BookingGym $booking): void
    {
        if ($booking->status !== GymBookingStatus::Booked || !$booking->tanggal->gt(Carbon::today())) {
            throw new BusinessRuleException('Booking hanya bisa dibatalkan paling lambat H-1.');
        }

        $booking->update(['status' => GymBookingStatus::Cancelled]);
    }

    /**
     * A member's gym bookings from today on (FR-BKG-02). One that is already
     * checked in stays listed, since it uses up the day.
     *
     * @return Collection<int, BookingGym>
     */
    public function upcomingGym(int $idMember): Collection
    {
        return BookingGym::where('id_member', $idMember)
            ->where('status', '!=', GymBookingStatus::Cancelled)
            ->where('tanggal', '>=', Carbon::today()->toDateString())
            ->orderBy('tanggal')
            ->get();
    }

    /**
     * A member's class bookings that haven't happened yet (FR-BKG-04).
     * Refunded Libur bookings stay listed so the member sees the class is off
     * (Q-8).
     *
     * @return Collection<int, BookingKelas>
     */
    public function upcomingKelas(int $idMember): Collection
    {
        return BookingKelas::with('jadwalHarian.kelas', 'jadwalHarian.instruktur', 'jadwalHarian.pengganti')
            ->where('id_member', $idMember)
            ->whereIn('status', [ClassBookingStatus::Booked, ClassBookingStatus::Libur])
            ->whereHas('jadwalHarian', fn ($q) => $q->where('hari', '>=', Carbon::today()->toDateString()))
            ->get()
            ->sortBy(fn (BookingKelas $b) => $b->jadwalHarian->hari->toDateString() . ' ' . $b->jadwalHarian->jam)
            ->values();
    }

    /**
     * A transaction-scoped lock on an arbitrary key (Postgres advisory lock).
     * SQLite already serialises writers, so it needs none.
     */
    private function lockKey(string $key): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::select('SELECT pg_advisory_xact_lock(?)', [crc32($key)]);
        }
    }

    /**
     * Book a class session and pay for it (DPPL 4.3). The session row is
     * locked, so bookings of one session are serialised and capacity holds.
     */
    public function bookKelas(int $idMember, int $idJadwalHarian, ?int $idPegawai = null): BookingKelas
    {
        return DB::transaction(function () use ($idMember, $idJadwalHarian, $idPegawai) {
            $member = Member::lockForUpdate()->findOrFail($idMember);
            $session = JadwalHarian::with('kelas')->lockForUpdate()->findOrFail($idJadwalHarian);

            if (!$this->membership->isActiveOn($member, $session->hari)) {
                throw new BusinessRuleException('Member tidak aktif pada tanggal kelas.');
            }
            if ($session->status === SessionStatus::Libur) {
                throw new BusinessRuleException('Kelas ini diliburkan.');
            }
            if ($session->startsAt()->lte(Carbon::now())) {
                throw new BusinessRuleException('Jadwal kelas sudah lewat.');
            }
            $this->assertWithinHorizon($session->hari);

            $active = fn () => $session->bookings()->whereIn('status', ClassBookingStatus::holdingPlace());

            if ($active()->where('id_member', $idMember)->exists()) {
                throw new BusinessRuleException('Member sudah booking kelas ini.', 409);
            }
            $clash = JadwalHarian::with('kelas')
                ->onDate($session->hari)
                ->overlapping($session->jam)
                ->whereHas('bookings', fn ($q) => $q
                    ->where('id_member', $idMember)
                    ->whereIn('status', ClassBookingStatus::holdingPlace()))
                ->first();
            if ($clash) {
                $jam = substr($clash->jam, 0, 5);
                throw new BusinessRuleException("Member sudah booking {$clash->kelas->nama_kelas} pukul {$jam} yang waktunya bentrok.", 409);
            }
            if ($active()->count() >= config('gym.kelas.capacity')) {
                throw new BusinessRuleException('Kuota kelas sudah penuh.');
            }

            // A package for this class that is still valid on the session date,
            // the one that expires first
            $paket = DepositKelas::usable($session->hari->toDateString())
                ->where('id_member', $idMember)
                ->where('id_kelas', $session->id_kelas)
                ->orderBy('berlaku_sampai')
                ->lockForUpdate()
                ->first();

            if ($paket) {
                $jenis = PaymentType::Paket;
                $harga = 0;
                $paket->decrement('jumlah_deposit_paket');
            } elseif ($member->sisa_deposit_reguler >= $session->kelas->tarif) {
                $jenis = PaymentType::Reguler;
                $harga = $session->kelas->tarif;
                $member->decrement('sisa_deposit_reguler', $harga);
            } else {
                throw new BusinessRuleException('Deposit tidak mencukupi untuk kelas ini.');
            }

            $booking = BookingKelas::create([
                'id_member'        => $idMember,
                'id_jadwal_harian' => $idJadwalHarian,
                'no_booking'       => 'tmp-' . Str::uuid(),
                'jenis'            => $jenis,
                'id_deposit_paket' => $paket?->id_deposit_paket,
                'harga'            => $harga,
                'status'           => ClassBookingStatus::Booked,
                'dibooking_pada'   => Carbon::now(),
                'id_pegawai'       => $idPegawai,
            ]);
            $booking->update(['no_booking' => Struk::number($booking->id_booking_kelas)]);

            return $booking;
        });
    }

    /**
     * Cancel a booking until H-1, or shortly after it was made (BR-14,
     * DPPL 4.4).
     */
    public function cancelKelas(int $idBooking): void
    {
        DB::transaction(function () use ($idBooking) {
            $booking = BookingKelas::with('jadwalHarian')->lockForUpdate()->findOrFail($idBooking);

            if ($booking->status !== ClassBookingStatus::Booked) {
                throw new BusinessRuleException('Booking ini tidak bisa dibatalkan lagi.');
            }
            if (Carbon::now()->gte($booking->cancellableUntil())) {
                $menit = (int) config('gym.booking.cancel_grace_minutes');
                throw new BusinessRuleException("Booking hanya bisa dibatalkan paling lambat H-1, atau dalam {$menit} menit setelah booking.");
            }

            $this->refundKelas($booking, $booking->jadwalHarian, ClassBookingStatus::Cancelled);
        });
    }

    /**
     * Cancel every booking of a member that hasn't started, or only those
     * after a date, refunding the classes. Call inside a transaction with
     * the member locked, so no new booking slips in.
     */
    public function cancelUpcoming(Member $member, ?CarbonInterface $after = null): void
    {
        $idMember = $member->id_member;
        $now = Carbon::now();
        $from = max($now->toDateString(), $after?->copy()->addDay()->toDateString() ?? '');

        BookingGym::where('id_member', $idMember)
            ->where('status', GymBookingStatus::Booked)
            ->where('tanggal', '>=', $from)
            ->lockForUpdate()
            ->get()
            ->filter(fn (BookingGym $b) => Carbon::parse("{$b->tanggal->toDateString()} {$b->slot_waktu}")->gt($now))
            ->each(fn (BookingGym $b) => $b->update(['status' => GymBookingStatus::Cancelled]));

        BookingKelas::with('jadwalHarian', 'paket')
            ->where('id_member', $idMember)
            ->where('status', ClassBookingStatus::Booked)
            ->whereHas('jadwalHarian', fn ($q) => $q->where('hari', '>=', $from))
            ->lockForUpdate()
            ->get()
            ->filter(fn (BookingKelas $b) => $b->jadwalHarian->startsAt()->gt($now))
            ->each(fn (BookingKelas $b) => $this->refundKelas($b, $b->jadwalHarian, ClassBookingStatus::Cancelled));
    }

    /**
     * Give back what a booking cost and mark it cancelled. Call inside a
     * transaction with the booking locked.
     */
    public function refundKelas(BookingKelas $booking, JadwalHarian $session, ClassBookingStatus $status): void
    {
        if ($booking->jenis === PaymentType::Paket) {
            $paket = $booking->paket
                // Bookings made before id_deposit_paket existed: the latest package for the class
                ?? DepositKelas::where('id_member', $booking->id_member)
                    ->where('id_kelas', $session->id_kelas)
                    ->whereNull('dibatalkan_pada')
                    ->orderByDesc('berlaku_sampai')
                    ->first();
            $paket?->increment('jumlah_deposit_paket');
        } else {
            Member::whereKey($booking->id_member)->increment('sisa_deposit_reguler', $booking->harga);
        }

        $booking->update(['status' => $status]);
    }
}
