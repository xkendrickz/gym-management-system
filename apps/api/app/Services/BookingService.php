<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Gym and class bookings (FR-BKG).
 */
class BookingService
{
    // booking_gym.status
    public const GYM_BOOKED = 0;
    public const GYM_ATTENDED = 1;
    public const GYM_CANCELLED = 2;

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
}
