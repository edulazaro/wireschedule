@props(['event' => 'demo'])

@livewire('wireschedule::scheduler', ['event' => $event], key('wireschedule-' . $event))
