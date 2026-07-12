<?php

namespace EduLazaro\WireSchedule\Calendar;

use EduLazaro\WireSchedule\Contracts\CalendarProvider;
use EduLazaro\WireSchedule\Models\Booking;

/**
 * Proveedor por defecto: no hay calendario externo. La disponibilidad sale del
 * config y las reservas de la propia BD, así que no hay nada "ocupado" fuera y
 * nada que empujar hacia afuera.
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
