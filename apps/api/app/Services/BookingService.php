<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gym and class bookings (FR-BKG).
 */
class BookingService
{
    // booking_gym.status
    public const GYM_BOOKED = 0;
    public const GYM_ATTENDED = 1;
    public const GYM_CANCELLED = 2;

    // booking_kelas.status
    public const KELAS_BOOKED = 0;
    public const KELAS_ATTENDED = 1;
    public const KELAS_CANCELLED = 2;
    public const KELAS_LIBUR = 3;

    public function __construct(private MembershipService $membership)
    {
    }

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
     * requests cannot both pass the capacity and once-a-day checks.
     */
    public function bookGym(int $idMember, string $tanggal, string $slot): object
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
        if (Carbon::parse($date->toDateString() . ' ' . $slotTime)->lte(Carbon::now())) {
            throw new BusinessRuleException('Slot waktu ini sudah dimulai.');
        }

        return DB::transaction(function () use ($idMember, $date, $slotTime) {
            $member = DB::table('member')->where('id_member', $idMember)->lockForUpdate()->first();

            if (!$this->membership->isActiveOn($member, $date)) {
                throw new BusinessRuleException('Member tidak aktif pada tanggal tersebut.');
            }

            $active = fn () => DB::table('booking_gym')
                ->where('tanggal', $date->toDateString())
                ->where('status', '!=', self::GYM_CANCELLED);

            if ($active()->where('id_member', $idMember)->exists()) {
                throw new BusinessRuleException('Member has already made a booking for this date');
            }

            // Serialise bookings of this slot so two members cannot both take the last place
            $this->lockKey("gym|{$date->toDateString()}|{$slotTime}");
            $taken = $active()->where('slot_waktu', $slotTime)->count();
            if ($taken >= config('gym.gym.capacity')) {
                throw new BusinessRuleException('Booking capacity reached limit');
            }

            $id = DB::table('booking_gym')->insertGetId([
                'id_member'  => $idMember,
                'tanggal'    => $date->toDateString(),
                'slot_waktu' => $slotTime,
                'status'     => self::GYM_BOOKED,
            ], 'id_booking_gym');

            return DB::table('booking_gym')->where('id_booking_gym', $id)->first();
        });
    }

    /**
     * Bookings open at most gym.booking.days_ahead days ahead (Q-4).
     */
    private function assertWithinHorizon(Carbon $date): void
    {
        $days = (int) config('gym.booking.days_ahead');
        if ($date->copy()->startOfDay()->gt(Carbon::today()->addDays($days))) {
            throw new BusinessRuleException("Booking hanya bisa dilakukan paling lama {$days} hari sebelumnya.");
        }
    }

    /**
     * The gym slots of a day with how many places are taken (BR-11, BR-12).
     *
     * @return array<int, array{slot_waktu:string, terisi:int, kapasitas:int, tersedia:bool}>
     */
    public function gymSlots(string $tanggal): array
    {
        $date = Carbon::parse($tanggal)->toDateString();
        $taken = DB::table('booking_gym')
            ->where('tanggal', $date)
            ->where('status', '!=', self::GYM_CANCELLED)
            ->groupBy('slot_waktu')
            ->select('slot_waktu', DB::raw('COUNT(*) as terisi'))
            ->pluck('terisi', 'slot_waktu');
        $capacity = (int) config('gym.gym.capacity');

        return array_map(function (string $slot) use ($date, $taken, $capacity) {
            $terisi = (int) ($taken[$slot] ?? 0);
            $started = Carbon::parse("{$date} {$slot}")->lte(Carbon::now());
            return [
                'slot_waktu' => $slot,
                'terisi'     => $terisi,
                'kapasitas'  => $capacity,
                'tersedia'   => !$started && $terisi < $capacity,
            ];
        }, config('gym.gym.slots'));
    }

    /**
     * Cancel a gym booking until H-1. The row stays with status cancelled.
     */
    public function cancelGym(object $booking): void
    {
        if ((int) $booking->status !== self::GYM_BOOKED
            || !Carbon::parse($booking->tanggal)->gt(Carbon::today())) {
            throw new BusinessRuleException('Cancel is only allowed at least one day in advance');
        }

        DB::table('booking_gym')
            ->where('id_booking_gym', $booking->id_booking_gym)
            ->update(['status' => self::GYM_CANCELLED]);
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
     *
     * @return array{id_booking_kelas:int, no_booking:string, jenis:string}
     */
    public function bookKelas(int $idMember, int $idJadwalHarian): array
    {
        return DB::transaction(function () use ($idMember, $idJadwalHarian) {
            $member = DB::table('member')->where('id_member', $idMember)->lockForUpdate()->first();
            DB::table('jadwal_harian')->where('id_jadwal_harian', $idJadwalHarian)->lockForUpdate()->first();
            $session = app(ScheduleService::class)->find($idJadwalHarian);

            if (!$this->membership->isActiveOn($member, $session->hari)) {
                throw new BusinessRuleException('Member tidak aktif pada tanggal kelas.');
            }
            if ((int) $session->status === ScheduleService::LIBUR) {
                throw new BusinessRuleException('Kelas ini diliburkan.');
            }
            if (ScheduleService::startsAt($session)->lte(Carbon::now())) {
                throw new BusinessRuleException('Jadwal kelas sudah lewat.');
            }
            $this->assertWithinHorizon(Carbon::parse($session->hari));

            $active = DB::table('booking_kelas')
                ->where('id_jadwal_harian', $idJadwalHarian)
                ->whereIn('status', [self::KELAS_BOOKED, self::KELAS_ATTENDED]);

            if ((clone $active)->where('id_member', $idMember)->exists()) {
                throw new BusinessRuleException('Member sudah booking kelas ini.', 409);
            }
            if ($active->count() >= config('gym.kelas.capacity')) {
                throw new BusinessRuleException('Kuota kelas sudah penuh.');
            }

            // A package for this class that is still valid on the session date,
            // the one that expires first
            $paket = DB::table('deposit_paket')
                ->where('id_member', $idMember)
                ->where('id_kelas', $session->id_kelas)
                ->where('jumlah_deposit_paket', '>', 0)
                ->where('berlaku_sampai', '>=', Carbon::parse($session->hari)->toDateString())
                ->orderBy('berlaku_sampai')
                ->lockForUpdate()
                ->first();

            if ($paket) {
                $jenis = 'paket';
                $harga = 0;
                DB::table('deposit_paket')->where('id_deposit_paket', $paket->id_deposit_paket)
                    ->decrement('jumlah_deposit_paket');
            } elseif ((float) $member->sisa_deposit_reguler >= (float) $session->tarif) {
                $jenis = 'reguler';
                $harga = $session->tarif;
                DB::table('member')->where('id_member', $idMember)
                    ->decrement('sisa_deposit_reguler', $harga);
            } else {
                throw new BusinessRuleException('Deposit tidak mencukupi untuk kelas ini.');
            }

            $id = DB::table('booking_kelas')->insertGetId([
                'id_member'        => $idMember,
                'id_jadwal_harian' => $idJadwalHarian,
                'no_booking'       => 'tmp-' . Str::uuid(),
                'jenis'            => $jenis,
                'id_deposit_paket' => $paket?->id_deposit_paket,
                'harga'            => $harga,
                'status'           => self::KELAS_BOOKED,
            ], 'id_booking_kelas');

            $noBooking = Carbon::now()->format('y.m') . '.' . $id;
            DB::table('booking_kelas')->where('id_booking_kelas', $id)->update(['no_booking' => $noBooking]);

            return ['id_booking_kelas' => $id, 'no_booking' => $noBooking, 'jenis' => $jenis];
        });
    }

    /**
     * A member cancels a booking until H-1 (DPPL 4.4).
     */
    public function cancelKelas(int $idBooking): void
    {
        DB::transaction(function () use ($idBooking) {
            $booking = DB::table('booking_kelas')->where('id_booking_kelas', $idBooking)->lockForUpdate()->first();
            $session = app(ScheduleService::class)->find($booking->id_jadwal_harian);

            if ((int) $booking->status !== self::KELAS_BOOKED
                || !Carbon::parse($session->hari)->gt(Carbon::today())) {
                throw new BusinessRuleException('Booking hanya bisa dibatalkan paling lambat H-1.');
            }

            $this->refundKelas($booking, $session, self::KELAS_CANCELLED);
        });
    }

    /**
     * Give back what a booking cost and mark it cancelled. Call inside a
     * transaction with the booking locked.
     */
    public function refundKelas(object $booking, object $session, int $status): void
    {
        if ($booking->jenis === 'paket') {
            $idPaket = $booking->id_deposit_paket
                // Bookings made before id_deposit_paket existed: the latest package for the class
                ?? DB::table('deposit_paket')
                    ->where('id_member', $booking->id_member)
                    ->where('id_kelas', $session->id_kelas)
                    ->orderByDesc('berlaku_sampai')
                    ->value('id_deposit_paket');
            if ($idPaket) {
                DB::table('deposit_paket')->where('id_deposit_paket', $idPaket)->increment('jumlah_deposit_paket');
            }
        } else {
            DB::table('member')->where('id_member', $booking->id_member)
                ->increment('sisa_deposit_reguler', (float) $booking->harga);
        }

        DB::table('booking_kelas')->where('id_booking_kelas', $booking->id_booking_kelas)->update(['status' => $status]);
    }
}
