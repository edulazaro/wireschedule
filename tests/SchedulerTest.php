<?php

namespace EduLazaro\WireSchedule\Tests;

use EduLazaro\WireSchedule\Livewire\Scheduler;
use EduLazaro\WireSchedule\Models\Booking;
use Livewire\Livewire;

class SchedulerTest extends TestCase
{
    /** @return list<\Symfony\Component\Mime\Email> */
    private function sentMails(): array
    {
        return array_map(
            fn ($message) => $message->getOriginalMessage(),
            iterator_to_array(app('mailer')->getSymfonyTransport()->messages()),
        );
    }

    private function fill($component)
    {
        return $component->set('name', 'Ada Lovelace')->set('email', 'ada@example.com')->set('phone', '600000000');
    }

    public function test_it_books_a_slot_and_tells_both_sides(): void
    {
        $this->at('2026-12-14 09:00');

        $this->fill(Livewire::test(Scheduler::class, ['event' => 'demo']))
            ->call('selectSlot', $this->utc('2026-12-15 10:00'))
            ->call('book')
            ->assertHasNoErrors()
            ->assertSet('done', true)
            ->assertDispatched('wireschedule-booked');

        $booking = Booking::sole();
        $this->assertSame('demo', $booking->event_type);
        $this->assertSame('2026-12-15 09:00:00', $booking->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-15 09:30:00', $booking->ends_at->format('Y-m-d H:i:s'));
        $this->assertSame('confirmed', $booking->status);

        $recipients = array_map(fn ($mail) => $mail->getTo()[0]->getAddress(), $this->sentMails());
        $this->assertEqualsCanonicalizing(['ada@example.com', 'organiser@example.com'], $recipients);
    }

    public function test_it_refuses_a_morning_once_the_cutoff_has_passed_with_the_page_open(): void
    {
        config()->set('wireschedule.events.demo.day_before', ['slots_before' => '14:00', 'until' => '14:00']);
        $this->at('2026-12-14 13:55');

        $component = $this->fill(Livewire::test(Scheduler::class, ['event' => 'demo']))
            ->call('selectSlot', $this->utc('2026-12-15 10:00'));

        $this->at('2026-12-14 14:05');

        $component->call('book')
            ->assertHasErrors('selectedSlot')
            ->assertSet('selectedSlot', null)
            ->assertSet('done', false);

        $this->assertSame(0, Booking::count());
        $this->assertSame([], $this->sentMails());
    }

    public function test_it_refuses_a_time_that_is_not_one_of_the_slots(): void
    {
        $this->at('2026-12-14 09:00');

        $this->fill(Livewire::test(Scheduler::class, ['event' => 'demo']))
            ->call('selectSlot', $this->utc('2026-12-15 10:15'))
            ->call('book')
            ->assertHasErrors('selectedSlot');

        $this->assertSame(0, Booking::count());
    }

    public function test_it_refuses_a_slot_someone_else_just_took(): void
    {
        $this->at('2026-12-14 09:00');

        $component = $this->fill(Livewire::test(Scheduler::class, ['event' => 'demo']))
            ->call('selectSlot', $this->utc('2026-12-15 10:00'));

        Booking::create([
            'event_type' => 'demo',
            'name' => 'Grace',
            'email' => 'grace@example.com',
            'starts_at' => $this->utc('2026-12-15 10:00'),
            'ends_at' => $this->utc('2026-12-15 10:30'),
            'timezone' => self::TZ,
            'duration_minutes' => 30,
        ]);

        $component->call('book')->assertHasErrors('selectedSlot');

        $this->assertSame(1, Booking::count());
    }

    public function test_an_unknown_meeting_type_is_a_404(): void
    {
        Livewire::test(Scheduler::class, ['event' => 'nope'])->assertNotFound();
    }
}
