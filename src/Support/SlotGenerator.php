<?php

namespace EduLazaro\WireSchedule\Support;

use Carbon\CarbonImmutable;
use EduLazaro\WireSchedule\Models\Booking;

/**
 * Computes the free slots of a meeting type from the availability declared in
 * config, subtracting the bookings already in the database.
 *
 * All availability is interpreted in the organiser timezone ($orgTz); slots are
 * returned with their label (organiser local time) and their starts_at/ends_at
 * marks in UTC ready to store.
 */
class SlotGenerator
{
    public function __construct(
        protected array $event,        // event type config
        protected string $orgTz,       // organiser timezone
        protected string $eventType,   // type key (to filter bookings)
    ) {
    }

    /** Dates (Y-m-d) with at least one free slot, up to days_ahead. */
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
     * Free slots of a given date.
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
        $closedBefore = $this->closedBefore($date);

        $booked = $this->bookedKeys($date);

        $slots = [];
        foreach ($ranges as [$from, $to]) {
            $cursor = CarbonImmutable::parse("$date $from", $this->orgTz);
            $rangeEnd = CarbonImmutable::parse("$date $to", $this->orgTz);

            while ($cursor->addMinutes($duration)->lte($rangeEnd)) {
                $slotStart = $cursor;
                $slotEnd = $cursor->addMinutes($duration);
                $utcKey = $slotStart->utc()->format('Y-m-d H:i');

                $closed = $closedBefore !== null && $slotStart->lt($closedBefore);

                if ($slotStart->gt($cutoff) && ! $closed && ! isset($booked[$utcKey])) {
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

    /**
     * Whether a slot (starts_at in UTC) is one of the slots still offered: inside
     * the availability and days_ahead, with its notice, and free.
     */
    public function isBookable(string $startsAtUtc): bool
    {
        $start = CarbonImmutable::parse($startsAtUtc, 'UTC');
        $date = $start->setTimezone($this->orgTz)->format('Y-m-d');

        $today = CarbonImmutable::now($this->orgTz)->startOfDay();
        $daysAhead = (int) ($this->event['days_ahead'] ?? 14);
        if ($date < $today->format('Y-m-d') || $date > $today->addDays($daysAhead)->format('Y-m-d')) {
            return false;
        }

        return in_array($start->format('Y-m-d H:i:s'), array_column($this->slotsForDate($date), 'starts_at'), true);
    }

    /**
     * The 'day_before' rule: the slots of $date that start before 'slots_before'
     * can only be booked until 'until' of the day before, so the organiser knows
     * a morning by the previous afternoon. Returns the time before which the
     * slots of $date are closed, or null when they are all still open.
     */
    protected function closedBefore(string $date): ?CarbonImmutable
    {
        $rule = $this->event['day_before'] ?? null;
        if (empty($rule['slots_before']) || empty($rule['until'])) {
            return null;
        }

        $dayBefore = CarbonImmutable::parse($date, $this->orgTz)->subDay()->format('Y-m-d');
        $deadline = CarbonImmutable::parse("$dayBefore {$rule['until']}", $this->orgTz);

        return CarbonImmutable::now($this->orgTz)->gte($deadline)
            ? CarbonImmutable::parse("$date {$rule['slots_before']}", $this->orgTz)
            : null;
    }

    /** Checks that a slot (starts_at in UTC) is still free. */
    public function isFree(string $startsAtUtc): bool
    {
        return ! Booking::query()
            ->ofType($this->eventType)
            ->confirmed()
            ->where('starts_at', CarbonImmutable::parse($startsAtUtc, 'UTC'))
            ->exists();
    }

    /** Keys (Y-m-d H:i UTC) already booked on that day. */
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
