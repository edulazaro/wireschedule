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
    /** Tipo de reunión (clave en config wireschedule.events). */
    #[Locked]
    public string $event = 'demo';

    /** Zona horaria del visitante (se detecta en el navegador). */
    public string $tz = '';

    public ?string $selectedDate = null;
    public ?string $selectedSlot = null;   // starts_at en UTC (Y-m-d H:i:s)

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

    /** Zona efectiva del visitante (fallback a la del organizador). */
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

    /** Validación en vivo de nombre y email al salir del campo. */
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

        // Reconfirma que el hueco sigue libre (evita carreras).
        if (! $this->generator()->isFree($this->selectedSlot)) {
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

        // Empuja al calendario externo si hay proveedor que escriba.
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

        // Confirmación a quien reserva.
        Mail::raw(
            "Tu reunión está confirmada.\n\n{$whenVisitor}\n\nSi necesitas cambiarla, responde a este correo.",
            fn ($m) => $m->to($booking->email)->subject('Reserva confirmada')
        );

        // Aviso al organizador.
        if ($to = config('wireschedule.notify.to')) {
            Mail::raw(
                "Nueva reserva ({$booking->event_type})\n\n{$booking->name} <{$booking->email}>\n{$booking->phone}\n{$whenOrg}\n\n{$booking->notes}",
                fn ($m) => $m->to($to)->subject('Nueva reserva: ' . $booking->name)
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
