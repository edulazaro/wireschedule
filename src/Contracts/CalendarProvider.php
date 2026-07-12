<?php

namespace EduLazaro\WireSchedule\Contracts;

use EduLazaro\WireSchedule\Models\Booking;

/**
 * Bridge to an external calendar. The 'local' provider does nothing:
 * availability comes from config and bookings from the database. Alternative
 * providers can read busy times and push events without touching the rest of
 * the package.
 */
interface CalendarProvider
{
    /**
     * UTC keys (Y-m-d H:i) that are busy in the external calendar within the
     * range, to drop them from the free slots. The local provider returns [].
     *
     * @return array<string, true>
     */
    public function busy(string $fromUtc, string $toUtc): array;

    /**
     * Creates the event in the external calendar when a booking is confirmed
     * and returns its remote id (or null if the provider does not write).
     */
    public function push(Booking $booking): ?string;
}
