<?php

namespace App\Enums;

/**
 * booking_gym.status
 */
enum GymBookingStatus: int
{
    case Booked = 0;
    case Attended = 1;
    case Cancelled = 2;
}
