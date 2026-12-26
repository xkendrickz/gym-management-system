<?php

namespace App\Enums;

/**
 * booking_kelas.status
 */
enum ClassBookingStatus: int
{
    case Booked = 0;
    case Attended = 1;
    case Cancelled = 2;
    // The session was made Libur and the booking refunded
    case Libur = 3;

    /**
     * Bookings that hold a place in the session.
     *
     * @return list<int>
     */
    public static function holdingPlace(): array
    {
        return [self::Booked->value, self::Attended->value];
    }

    /**
     * Bookings of the people staff may need to call: those who hold a place,
     * and those who lost it when the session became Libur.
     *
     * @return list<int>
     */
    public static function participants(): array
    {
        return [...self::holdingPlace(), self::Libur->value];
    }
}
