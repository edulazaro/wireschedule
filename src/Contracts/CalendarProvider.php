<?php

namespace EduLazaro\WireSchedule\Contracts;

use EduLazaro\WireSchedule\Models\Booking;

/**
 * Puente hacia un calendario externo. El proveedor 'local' no hace nada
 * (la disponibilidad sale del config y las reservas de la BD). Un proveedor
 * 'google' futuro implementará busy() leyendo freebusy y push() creando el
 * evento con enlace de Meet, sin tocar el resto del paquete.
 */
interface CalendarProvider
{
    /**
     * Marcas UTC (Y-m-d H:i) ocupadas en el calendario externo dentro del rango,
     * para descartarlas de los huecos. El proveedor local devuelve [].
     *
     * @return array<string, true>
     */
    public function busy(string $fromUtc, string $toUtc): array;

    /**
     * Crea el evento en el calendario externo al confirmar una reserva y
     * devuelve su id remoto (o null si el proveedor no escribe).
     */
    public function push(Booking $booking): ?string;
}
