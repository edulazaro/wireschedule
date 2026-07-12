<div class="ws-root" data-wireschedule
     x-data="{
        tz: Intl.DateTimeFormat().resolvedOptions().timeZone,
        init() { if (this.tz) { $wire.set('tz', this.tz, false) } }
     }">

    @if($done)
        {{-- Confirmación --}}
        <div class="ws-done">
            <div class="ws-done-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </div>
            <h3 class="ws-done-title">{{ __('wireschedule::wireschedule.confirmed_title') }}</h3>
            <p class="ws-done-when">{{ $confirmedLabel }}</p>
            <p class="ws-done-sub">{{ __('wireschedule::wireschedule.confirmed_sub', ['email' => $email]) }}</p>
        </div>
    @else
        <div class="ws-head">
            <span class="ws-eyebrow">{{ $event['label'] ?? '' }}</span>
            <span class="ws-duration">{{ __('wireschedule::wireschedule.minutes', ['n' => $event['duration'] ?? 30]) }}</span>
        </div>

        @if(count($dates) === 0)
            <p class="ws-empty">{{ __('wireschedule::wireschedule.no_slots') }}</p>
        @else
            {{-- Fechas --}}
            <div class="ws-dates" role="tablist">
                @foreach($dates as $d)
                    @php $c = \Carbon\CarbonImmutable::parse($d)->locale(app()->getLocale()); @endphp
                    <button type="button" wire:key="d-{{ $d }}" wire:click="selectDate('{{ $d }}')"
                            class="ws-date {{ $selectedDate === $d ? 'is-active' : '' }}">
                        <span class="ws-date-dow">{{ $c->isoFormat('ddd') }}</span>
                        <span class="ws-date-day">{{ $c->format('j') }}</span>
                        <span class="ws-date-mon">{{ $c->isoFormat('MMM') }}</span>
                    </button>
                @endforeach
            </div>

            {{-- Huecos --}}
            <div class="ws-slots">
                @forelse($slots as $s)
                    <button type="button" wire:key="s-{{ $s['starts_at'] }}" wire:click="selectSlot('{{ $s['starts_at'] }}')"
                            class="ws-slot {{ $selectedSlot === $s['starts_at'] ? 'is-active' : '' }}">
                        {{ $s['label'] }}
                    </button>
                @empty
                    <p class="ws-empty">{{ __('wireschedule::wireschedule.no_slots_day') }}</p>
                @endforelse
            </div>
            @error('selectedSlot') <p class="ws-error">{{ $message }}</p> @enderror

            {{-- Formulario (al elegir hueco) --}}
            @if($selectedSlot)
                <form wire:submit="book" class="ws-form">
                    <div class="ws-field">
                        <label class="ws-label" for="ws-name">{{ __('wireschedule::wireschedule.name') }}<span class="ws-req" aria-hidden="true">*</span></label>
                        <input id="ws-name" type="text" wire:model.blur="name" class="ws-input" autocomplete="name" required autofocus>
                        @error('name') <span class="ws-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="ws-field">
                        <label class="ws-label" for="ws-email">{{ __('wireschedule::wireschedule.email') }}<span class="ws-req" aria-hidden="true">*</span></label>
                        <input id="ws-email" type="email" wire:model.blur="email" class="ws-input" autocomplete="email" required>
                        @error('email') <span class="ws-error">{{ $message }}</span> @enderror
                    </div>

                    @if($ask['phone'] ?? false)
                        <div class="ws-field">
                            <label class="ws-label" for="ws-phone">{{ __('wireschedule::wireschedule.phone') }}</label>
                            <input id="ws-phone" type="tel" wire:model="phone" class="ws-input" autocomplete="tel">
                        </div>
                    @endif

                    @if($ask['notes'] ?? false)
                        <div class="ws-field">
                            <label class="ws-label" for="ws-notes">{{ __('wireschedule::wireschedule.notes') }}</label>
                            <textarea id="ws-notes" wire:model="notes" rows="2" class="ws-input"></textarea>
                        </div>
                    @endif

                    <button type="submit" class="ws-submit" wire:loading.attr="disabled" wire:target="book">
                        <span wire:loading.remove wire:target="book">{{ __('wireschedule::wireschedule.confirm') }}</span>
                        <span wire:loading wire:target="book">{{ __('wireschedule::wireschedule.confirming') }}</span>
                    </button>
                </form>
            @endif
        @endif
    @endif
</div>
