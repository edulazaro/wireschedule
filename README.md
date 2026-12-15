![Wireschedule](art/banner.png)

# Wireschedule

Self-hosted meeting scheduler for Laravel, a lightweight on-brand alternative to Calendly. Availability is defined in config, bookings live in your own database, and the UI is a Livewire component you drop anywhere. Part of the `wire*` family: themeable through the shared `data-wire-theme` attribute, visually coherent with [wiremodal](https://github.com/edulazaro/wiremodal), [wiretoast](https://github.com/edulazaro/wiretoast), [wirecookies](https://github.com/edulazaro/wirecookies) and [wirebug](https://github.com/edulazaro/wirebug).

## Requirements

- PHP 8.2+
- Laravel 11+
- Livewire 3

## Installation

```bash
composer require edulazaro/wireschedule
php artisan migrate
```

Import the CSS in your bundle:

```css
@import '../../vendor/edulazaro/wireschedule/resources/css/wireschedule.css';
```

## Usage

Drop the scheduler anywhere:

```blade
<x-wireschedule event="demo" />
```

Pick the theme once on `<html>` (shared with the rest of the family):

```html
<html data-wire-theme="studio">
```

## How it works

- **Availability** is declared per event type in `config/wireschedule.php`: weekly recurring ranges (in the organiser's timezone), slot duration, buffer, how far ahead bookings are allowed and minimum notice.
- **Free slots** are computed as that availability minus the bookings already in your `wireschedule_bookings` table. The visitor's browser timezone is detected and used to display and store times; everything is persisted in UTC.
- **No third party**: lead data stays in your database. A unique `(event_type, starts_at)` index prevents double-booking, re-checked at confirm time to avoid races.

## Config

```bash
php artisan vendor:publish --tag=wireschedule-config
```

```php
'timezone' => 'Europe/Madrid',      // organiser timezone
'ask' => ['phone' => true, 'notes' => true],
'notify' => ['to' => null],         // organiser email notified on each booking (null = no notice)
'events' => [
    'demo' => [
        'label' => 'Demo',
        'duration' => 30, 'buffer' => 0, 'days_ahead' => 21, 'min_notice' => 120,
        // Optional: slots before 14:00 can only be booked until 14:00 of the day before
        'day_before' => ['slots_before' => '14:00', 'until' => '14:00'],
        'availability' => [
            1 => [['10:00','14:00'], ['16:00','18:00']],  // 1 = Monday ... 7 = Sunday
        ],
    ],
],
```

## Reading bookings

```php
use EduLazaro\WireSchedule\Models\Booking;

Booking::ofType('demo')->confirmed()->upcoming()->orderBy('starts_at')->get();
$booking->booker;   // polymorphic: who booked (User, ... or null for guests)
```

## Events

- `wireschedule-booked` is dispatched on the Livewire component after a successful booking (with the `id`), so the host app can toast or track it.

## Sponsors

Wireschedule is supported by the following sponsors. Thank you for keeping it growing:

<p>
  <a href="https://kenodo.com"><img src="art/logo-kenodo.png" width="24" alt="Kenodo"></a>&nbsp;<a href="https://kenodo.com">Kenodo</a>&nbsp;&nbsp;&nbsp;&nbsp;
  <a href="https://andorradev.com"><img src="art/logo-andorradev.png" width="24" alt="AndorraDev"></a>&nbsp;<a href="https://andorradev.com">AndorraDev</a>
</p>

## Author

Created by [Edu Lazaro](https://edulazaro.com)

## License

Wireschedule is open-sourced software licensed under the [MIT license](LICENSE.md).
