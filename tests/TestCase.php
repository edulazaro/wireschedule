<?php

namespace EduLazaro\WireSchedule\Tests;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use EduLazaro\WireSchedule\WireScheduleServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected const TZ = 'Europe/Madrid';

    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [LivewireServiceProvider::class, WireScheduleServiceProvider::class];
    }

    /**
     * @param  \Illuminate\Foundation\Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('k', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        $app['config']->set('mail.default', 'array');
        $app['config']->set('wireschedule.timezone', self::TZ);
        $app['config']->set('wireschedule.notify.to', 'organiser@example.com');
        $app['config']->set('wireschedule.events.demo', $this->demo());
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    protected function tearDown(): void
    {
        $this->resetClock();

        parent::tearDown();
    }

    /**
     * Mornings and afternoons on weekdays, Friday mornings only.
     *
     * @return array<string, mixed>
     */
    protected function demo(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Demo',
            'duration' => 30,
            'buffer' => 0,
            'days_ahead' => 21,
            'min_notice' => 120,
            'day_before' => null,
            'availability' => [
                1 => [['10:00', '14:00'], ['16:00', '20:30']],
                2 => [['10:00', '14:00'], ['16:00', '20:30']],
                3 => [['10:00', '14:00'], ['16:00', '20:30']],
                4 => [['10:00', '14:00'], ['16:00', '20:30']],
                5 => [['10:00', '14:00']],
            ],
        ], $overrides);
    }

    /** Freezes the clock at a time of the organiser's timezone. */
    protected function at(string $localTime): void
    {
        $now = CarbonImmutable::parse($localTime, self::TZ);
        CarbonImmutable::setTestNow($now);
        Carbon::setTestNow($now);
    }

    protected function resetClock(): void
    {
        CarbonImmutable::setTestNow();
        Carbon::setTestNow();
    }

    /** starts_at in UTC, as a slot carries it, of a time of the organiser's timezone. */
    protected function utc(string $localTime): string
    {
        return CarbonImmutable::parse($localTime, self::TZ)->utc()->format('Y-m-d H:i:s');
    }
}
