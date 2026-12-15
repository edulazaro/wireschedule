<?php

namespace EduLazaro\WireSchedule\Tests;

use EduLazaro\WireSchedule\Models\Booking;
use EduLazaro\WireSchedule\Support\SlotGenerator;

class SlotGeneratorTest extends TestCase
{
    private function generator(array $overrides = []): SlotGenerator
    {
        return new SlotGenerator($this->demo($overrides), self::TZ, 'demo');
    }

    /** @return list<string> */
    private function labels(string $date, array $overrides = []): array
    {
        return array_column($this->generator($overrides)->slotsForDate($date), 'label');
    }

    private function book(string $localTime, string $type = 'demo', string $status = 'confirmed'): void
    {
        Booking::create([
            'event_type' => $type,
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'starts_at' => $this->utc($localTime),
            'ends_at' => $this->utc($localTime . ' +30 minutes'),
            'timezone' => self::TZ,
            'duration_minutes' => 30,
            'status' => $status,
        ]);
    }

    public function test_slots_follow_the_weekly_availability(): void
    {
        $this->at('2026-12-13 09:00'); // Sunday

        $monday = $this->labels('2026-12-14');
        $this->assertSame('10:00', $monday[0]);
        $this->assertContains('13:30', $monday);
        $this->assertNotContains('14:00', $monday);
        $this->assertContains('16:00', $monday);
        $this->assertSame('20:00', end($monday));
        $this->assertCount(17, $monday);

        $this->assertNotContains('16:00', $this->labels('2026-12-18')); // Friday: mornings only
        $this->assertSame([], $this->labels('2026-12-19'));             // Saturday
    }

    public function test_a_slot_carries_its_local_label_and_its_utc_times(): void
    {
        $this->at('2026-12-13 09:00');

        $slot = $this->generator()->slotsForDate('2026-12-14')[0];

        $this->assertSame('10:00', $slot['label']);
        $this->assertSame('2026-12-14 09:00:00', $slot['starts_at']);
        $this->assertSame('2026-12-14 09:30:00', $slot['ends_at']);
    }

    public function test_min_notice_hides_the_slots_too_close_to_now(): void
    {
        $this->at('2026-12-14 11:00');

        $labels = $this->labels('2026-12-14');

        $this->assertNotContains('12:30', $labels);
        $this->assertNotContains('13:00', $labels);
        $this->assertContains('13:30', $labels);
    }

    public function test_without_day_before_a_morning_can_be_booked_overnight(): void
    {
        $this->at('2026-12-15 04:06');

        $this->assertContains('10:00', $this->labels('2026-12-15'));
    }

    public function test_day_before_closes_the_mornings_at_the_cutoff_of_the_previous_day(): void
    {
        $rule = ['day_before' => ['slots_before' => '14:00', 'until' => '14:00']];

        $this->at('2026-12-14 13:59');
        $this->assertContains('10:00', $this->labels('2026-12-15', $rule));

        $this->at('2026-12-14 14:00');
        $tuesday = $this->labels('2026-12-15', $rule);
        $this->assertNotContains('10:00', $tuesday);
        $this->assertNotContains('13:30', $tuesday);
        $this->assertSame('16:00', $tuesday[0]);
    }

    public function test_day_before_leaves_the_afternoons_to_min_notice(): void
    {
        $this->at('2026-12-15 04:06');

        $today = $this->labels('2026-12-15', ['day_before' => ['slots_before' => '14:00', 'until' => '14:00']]);

        $this->assertNotContains('10:00', $today);
        $this->assertSame('16:00', $today[0]);
    }

    public function test_day_before_reaches_over_the_weekend(): void
    {
        $rule = ['day_before' => ['slots_before' => '14:00', 'until' => '14:00']];

        $this->at('2026-12-19 11:00'); // Saturday
        $this->assertContains('10:00', $this->labels('2026-12-21', $rule));

        $this->at('2026-12-20 15:00'); // Sunday
        $this->assertNotContains('10:00', $this->labels('2026-12-21', $rule));
    }

    public function test_a_booked_slot_is_not_offered_but_one_of_another_type_or_cancelled_is(): void
    {
        $this->at('2026-12-13 09:00');
        $this->book('2026-12-14 10:00');
        $this->book('2026-12-14 10:30', type: 'call');
        $this->book('2026-12-14 11:00', status: 'cancelled');

        $labels = $this->labels('2026-12-14');

        $this->assertNotContains('10:00', $labels);
        $this->assertContains('10:30', $labels);
        $this->assertContains('11:00', $labels);
    }

    public function test_available_dates_stop_at_days_ahead_and_skip_days_without_slots(): void
    {
        $this->at('2026-12-14 09:00'); // Monday

        $dates = $this->generator(['days_ahead' => 7])->availableDates();

        $this->assertSame('2026-12-14', $dates[0]);
        $this->assertNotContains('2026-12-19', $dates);
        $this->assertNotContains('2026-12-20', $dates);
        $this->assertSame('2026-12-21', end($dates));
    }

    public function test_is_bookable_only_for_a_slot_still_offered(): void
    {
        $this->at('2026-12-14 14:00');
        $generator = $this->generator(['days_ahead' => 7, 'day_before' => ['slots_before' => '14:00', 'until' => '14:00']]);

        $this->assertTrue($generator->isBookable($this->utc('2026-12-15 16:00')));
        $this->assertFalse($generator->isBookable($this->utc('2026-12-15 10:00')), 'closed by day_before');
        $this->assertFalse($generator->isBookable($this->utc('2026-12-14 16:00')), 'inside min_notice');
        $this->assertFalse($generator->isBookable($this->utc('2026-12-15 16:15')), 'not a slot');
        $this->assertFalse($generator->isBookable($this->utc('2026-12-19 10:00')), 'no availability');
        $this->assertFalse($generator->isBookable($this->utc('2026-12-22 16:00')), 'past days_ahead');
        $this->assertFalse($generator->isBookable($this->utc('2026-12-11 16:00')), 'in the past');

        $this->book('2026-12-15 16:00');
        $this->assertFalse($generator->isBookable($this->utc('2026-12-15 16:00')), 'taken');
    }
}
