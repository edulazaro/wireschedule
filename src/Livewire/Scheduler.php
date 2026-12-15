<?php

namespace EduLazaro\WireSchedule\Livewire;

use Carbon\CarbonImmutable;
use EduLazaro\WireSchedule\Contracts\CalendarProvider;
use EduLazaro\WireSchedule\Models\Booking;
use EduLazaro\WireSchedule\Support\SlotGenerator;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Scheduler extends Component
{
    /** Meeting type (key in the wireschedule.events config). */
    #[Locked]
    public string $event = 'demo';

    /** Visitor timezone (detected in the browser). */
    public string $tz = '';

    public ?string $selectedDate = null;
    public ?string $selectedSlot = null;   // starts_at in UTC (Y-m-d H:i:s)

    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $notes = '';

    public bool $done = false;
    public ?string $confirmedLabel = null;

    public function mount(string $event = 'demo'): void
    {
        abort_unless(is_array($this->eventConfig($event)), 404);
        $this->event = $event;
        $this->tz = config('wireschedule.timezone', 'UTC');

        $dates = $this->generator()->availableDates();
        $this->selectedDate = $dates[0] ?? null;
    }

    protected function eventConfig(?string $event = null): ?array
    {
        return config('wireschedule.events.' . ($event ?? $this->event));
    }

    protected function generator(): SlotGenerator
    {
        return new SlotGenerator(
            $this->eventConfig(),
            config('wireschedule.timezone', 'UTC'),
            $this->event,
        );
    }

    /** Effective visitor timezone (falls back to the organiser's). */
    protected function visitorTz(): string
    {
        return $this->tz ?: config('wireschedule.timezone', 'UTC');
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $date;
        $this->selectedSlot = null;
    }

    public function selectSlot(string $startsAtUtc): void
    {
        $this->selectedSlot = $startsAtUtc;
    }

    /** Live validation of name and email on blur. */
    public function updated(string $property): void
    {
        if (in_array($property, ['name', 'email'], true)) {
            $this->validateOnly($property, [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email:rfc', 'max:190'],
            ]);
        }
    }

    public function book(): void
    {
        $ask = config('wireschedule.ask', []);

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'selectedSlot' => ['required', 'string'],
        ]);

        $event = $this->eventConfig();
        $duration = (int) ($event['duration'] ?? 30);

        // Re-check the slot is still offered: free (avoids races), and still within
        // the notice and the day_before rule for a page left open for a while.
        if (! $this->generator()->isBookable($this->selectedSlot)) {
            $this->addError('selectedSlot', __('wireschedule::wireschedule.slot_taken'));
            $this->selectedSlot = null;
            return;
        }

        $startUtc = CarbonImmutable::parse($this->selectedSlot, 'UTC');
        $endUtc = $startUtc->addMinutes($duration);

        $booking = new Booking([
            'event_type' => $this->event,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone ?: null,
            'notes' => $this->notes ?: null,
            'starts_at' => $startUtc,
            'ends_at' => $endUtc,
            'timezone' => $this->visitorTz(),
            'duration_minutes' => $duration,
            'status' => 'confirmed',
        ]);

        if ($user = auth()->user()) {
            $booking->booker()->associate($user);
        }

        $booking->save();

        // Push to the external calendar if a writing provider is bound.
        if ($remoteId = app(CalendarProvider::class)->push($booking)) {
            $booking->update(['remote_event_id' => $remoteId]);
        }

        $this->notify($booking);

        $this->confirmedLabel = $startUtc->setTimezone($this->visitorTz())
            ->locale(app()->getLocale())
            ->isoFormat('dddd D MMMM, HH:mm');
        $this->done = true;

        $this->dispatch('wireschedule-booked', id: $booking->id);
    }

    protected function notify(Booking $booking): void
    {
        $orgTz = config('wireschedule.timezone', 'UTC');
        $whenOrg = $booking->starts_at->copy()->setTimezone($orgTz)->format('Y-m-d H:i') . " ($orgTz)";
        $whenVisitor = $booking->starts_at->copy()->setTimezone($booking->timezone)
            ->locale(app()->getLocale())->isoFormat('dddd D MMMM YYYY, HH:mm') . " ({$booking->timezone})";

        // Confirmation to whoever booked.
        Mail::raw(
            __('wireschedule::wireschedule.mail_confirmed_body', ['when' => $whenVisitor]),
            fn ($m) => $m->to($booking->email)->subject(__('wireschedule::wireschedule.mail_confirmed_subject'))
        );

        // Notice to the organiser.
        if ($to = config('wireschedule.notify.to')) {
            Mail::raw(
                __('wireschedule::wireschedule.mail_notice_body', [
                    'type' => $booking->event_type,
                    'name' => $booking->name,
                    'email' => $booking->email,
                    'phone' => $booking->phone,
                    'when' => $whenOrg,
                    'notes' => $booking->notes,
                ]),
                fn ($m) => $m->to($to)->subject(__('wireschedule::wireschedule.mail_notice_subject', ['name' => $booking->name]))
            );
        }
    }

    public function render()
    {
        $dates = $this->generator()->availableDates();
        $slots = $this->selectedDate ? $this->generator()->slotsForDate($this->selectedDate) : [];

        return view('wireschedule::livewire.scheduler', [
            'event' => $this->eventConfig(),
            'dates' => $dates,
            'slots' => $slots,
            'ask' => config('wireschedule.ask', []),
        ]);
    }
}
