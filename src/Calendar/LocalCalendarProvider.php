<?php

namespace EduLazaro\WireSchedule\Calendar;

use EduLazaro\WireSchedule\Contracts\CalendarProvider;
use EduLazaro\WireSchedule\Models\Booking;

/**
 * Default provider: no external calendar. Availability comes from config and
 * bookings from the database, so there is nothing "busy" outside and nothing
 * to push out.
 */
class LocalCalendarProvider implements CalendarProvider
{
    public function busy(string $fromUtc, string $toUtc): array
    {
        return [];
    }

    public function push(Booking $booking): ?string
    {
        return null;
    }
}
