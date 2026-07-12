<?php

namespace EduLazaro\WireSchedule;

use EduLazaro\WireSchedule\Calendar\LocalCalendarProvider;
use EduLazaro\WireSchedule\Contracts\CalendarProvider;
use EduLazaro\WireSchedule\Livewire\Scheduler;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class WireScheduleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/wireschedule.php', 'wireschedule');

        // Proveedor de calendario intercambiable. Por ahora solo 'local';
        // 'google' se enchufará aquí en fase 2 sin tocar el resto.
        $this->app->bind(CalendarProvider::class, function () {
            return match (config('wireschedule.calendar', 'local')) {
                default => new LocalCalendarProvider(),
            };
        });
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'wireschedule');
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'wireschedule');
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        Livewire::component('wireschedule::scheduler', Scheduler::class);

        // Azúcar: <x-wireschedule event="demo" /> renderiza el componente Livewire.
        Blade::component('wireschedule::components.wireschedule', 'wireschedule');

        $this->publishes([
            __DIR__ . '/../config/wireschedule.php' => config_path('wireschedule.php'),
        ], 'wireschedule-config');

        $this->publishes([
            __DIR__ . '/../resources/views' => resource_path('views/vendor/wireschedule'),
        ], 'wireschedule-views');

        $this->publishes([
            __DIR__ . '/../resources/css/wireschedule.css' => resource_path('css/vendor/wireschedule.css'),
        ], 'wireschedule-css');

        $this->publishes([
            __DIR__ . '/../lang' => $this->app->langPath('vendor/wireschedule'),
        ], 'wireschedule-lang');

        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'wireschedule-migrations');
    }
}
