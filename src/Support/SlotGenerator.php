<?php

namespace EduLazaro\WireSchedule\Support;

use Carbon\CarbonImmutable;
use EduLazaro\WireSchedule\Models\Booking;

/**
 * Calcula los huecos libres de un tipo de reunión a partir de la disponibilidad
 * declarada en config, restando las reservas ya existentes en la BD.
 *
 * Toda la disponibilidad se interpreta en la zona del organizador ($orgTz);
 * los huecos se devuelven con su etiqueta (hora local del organizador) y sus
 * marcas starts_at/ends_at en UTC listas para guardar.
 */
class SlotGenerator
{
    public function __construct(
        protected array $event,        // config del tipo de evento
        protected string $orgTz,       // zona horaria del organizador
        protected string $eventType,   // clave del tipo (para filtrar reservas)
    ) {
    }

    /** Fechas (Y-m-d) con al menos un hueco libre, hasta days_ahead. */
    public function availableDates(): array
    {
        $daysAhead = (int) ($this->event['days_ahead'] ?? 14);
        $today = CarbonImmutable::now($this->orgTz)->startOfDay();

        $dates = [];
        for ($i = 0; $i <= $daysAhead; $i++) {
            $day = $today->addDays($i);
            if (empty($this->event['availability'][$day->isoWeekday()])) {
                continue;
            }
            if (count($this->slotsForDate($day->format('Y-m-d'))) > 0) {
                $dates[] = $day->format('Y-m-d');
            }
        }

        return $dates;
    }

    /**
     * Huecos libres de una fecha concreta.
     * @return array<int, array{label:string, starts_at:string, ends_at:string}>
     */
    public function slotsForDate(string $date): array
    {
        $dow = CarbonImmutable::parse($date, $this->orgTz)->isoWeekday();
        $ranges = $this->event['availability'][$dow] ?? [];
        if (! $ranges) {
            return [];
        }

        $duration = (int) ($this->event['duration'] ?? 30);
        $buffer = (int) ($this->event['buffer'] ?? 0);
        $minNotice = (int) ($this->event['min_notice'] ?? 0);
        $cutoff = CarbonImmutable::now($this->orgTz)->addMinutes($minNotice);

        $booked = $this->bookedKeys($date);

        $slots = [];
        foreach ($ranges as [$from, $to]) {
            $cursor = CarbonImmutable::parse("$date $from", $this->orgTz);
            $rangeEnd = CarbonImmutable::parse("$date $to", $this->orgTz);

            while ($cursor->addMinutes($duration)->lte($rangeEnd)) {
                $slotStart = $cursor;
                $slotEnd = $cursor->addMinutes($duration);
                $utcKey = $slotStart->utc()->format('Y-m-d H:i');

                if ($slotStart->gt($cutoff) && ! isset($booked[$utcKey])) {
                    $slots[] = [
                        'label' => $slotStart->format('H:i'),
                        'starts_at' => $slotStart->utc()->format('Y-m-d H:i:s'),
                        'ends_at' => $slotEnd->utc()->format('Y-m-d H:i:s'),
                    ];
                }

                $cursor = $slotEnd->addMinutes($buffer);
            }
        }

        return $slots;
    }

    /** Comprueba que un hueco (starts_at en UTC) sigue libre. */
    public function isFree(string $startsAtUtc): bool
    {
        return ! Booking::query()
            ->ofType($this->eventType)
            ->confirmed()
            ->where('starts_at', CarbonImmutable::parse($startsAtUtc, 'UTC'))
            ->exists();
    }

    /** Marcas (Y-m-d H:i UTC) ya reservadas ese día. */
    protected function bookedKeys(string $date): array
    {
        $dayStart = CarbonImmutable::parse("$date 00:00", $this->orgTz)->utc();
        $dayEnd = CarbonImmutable::parse("$date 23:59:59", $this->orgTz)->utc();

        return Booking::query()
            ->ofType($this->eventType)
            ->confirmed()
            ->whereBetween('starts_at', [$dayStart, $dayEnd])
            ->pluck('starts_at')
            ->mapWithKeys(fn ($d) => [CarbonImmutable::parse($d)->utc()->format('Y-m-d H:i') => true])
            ->all();
    }
}
