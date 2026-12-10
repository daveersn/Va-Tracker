<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Schedule;

test('the database backup is due on alternate Sundays across the new year', function (string $date, bool $isDue): void {
    $this->app->instance('env', 'production');
    config(['backup.enabled' => true]);
    $this->travelTo(Date::parse($date, 'UTC'));

    $due = Schedule::dueEvents($this->app)->contains(
        fn (Event $event): bool => $event->description === 'database-backup' && $event->filtersPass($this->app),
    );

    expect($due)->toBe($isDue);
})->with([
    ['2026-12-27 03:30', true],
    ['2027-01-03 03:30', false],
    ['2027-01-10 03:30', true],
    ['2027-01-10 03:31', false],
]);

test('the database backup only rotates archives after a successful upload', function (int $backupExitCode): void {
    $event = collect(Schedule::events())->firstWhere('description', 'database-backup');

    expect($event)->not->toBeNull();

    Artisan::shouldReceive('call')->once()->with('backup:run', ['--only-db' => true])->andReturn($backupExitCode);
    Artisan::shouldReceive('call')->times($backupExitCode === 0 ? 1 : 0)->with('backup:clean')->andReturn(0);

    $event->run($this->app);

    expect($event->exitCode)->toBe($backupExitCode);
})->with([0, 1]);

test('the database backup is opt-in and limited to production', function (string $environment, bool $enabled): void {
    $this->app->instance('env', $environment);
    config(['backup.enabled' => $enabled]);
    $this->travelTo(Date::parse('2026-12-27 03:30', 'UTC'));

    $due = Schedule::dueEvents($this->app)->contains(
        fn (Event $event): bool => $event->description === 'database-backup' && $event->filtersPass($this->app),
    );

    expect($due)->toBeFalse();
})->with([
    ['production', false],
    ['local', true],
]);
