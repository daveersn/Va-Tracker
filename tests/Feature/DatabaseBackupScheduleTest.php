<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Process\FakeProcessResult;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

it('schedules the database backup every other Sunday in opted-in production', function (string $date, string $environment, bool $enabled, bool $isDue): void {
    $this->app->instance('env', $environment);
    config(['backup.enabled' => $enabled]);
    $this->travelTo(Date::parse($date, 'UTC'));

    $due = Schedule::dueEvents($this->app)->contains(
        fn (Event $event): bool => $event->description === 'database-backup' && $event->filtersPass($this->app),
    );

    expect($due)->toBe($isDue);
})->with([
    'before the first backup' => ['2026-11-29 03:30', 'production', true, false],
    'first backup' => ['2026-12-13 03:30', 'production', true, true],
    'next backup' => ['2026-12-27 03:30', 'production', true, true],
    'off week in the new year' => ['2027-01-03 03:30', 'production', true, false],
    'due week in the new year' => ['2027-01-10 03:30', 'production', true, true],
    'after the scheduled minute' => ['2027-01-10 03:31', 'production', true, false],
    'disabled in production' => ['2026-12-27 03:30', 'production', false, false],
    'enabled locally' => ['2026-12-27 03:30', 'local', true, false],
]);

it('rotates archives only after a successful backup and reports a failed rotation', function (int $backupExitCode, int $cleanupExitCode, int $expectedExitCode): void {
    $lockPath = Storage::fake('local')->path('deploy.lock');
    config(['backup.deploy_lock' => $lockPath]);
    $event = collect(Schedule::events())->firstWhere('description', 'database-backup');

    expect($event)->not->toBeNull();

    Process::fake(function (PendingProcess $process) use ($lockPath, $backupExitCode, $cleanupExitCode): FakeProcessResult {
        $otherHandle = fopen($lockPath, 'r+');

        try {
            expect(flock($otherHandle, LOCK_EX | LOCK_NB))->toBeFalse();
        } finally {
            fclose($otherHandle);
        }

        return Process::result(exitCode: $process->command[3] === 'backup:run' ? $backupExitCode : $cleanupExitCode);
    });

    $event->run($this->app);

    $artisan = [PHP_BINARY, base_path('artisan'), '--no-interaction'];
    Process::assertRan(fn (PendingProcess $process): bool => $process->command === [...$artisan, 'backup:run', '--only-db']);
    if ($backupExitCode === 0) {
        Process::assertRan(fn (PendingProcess $process): bool => $process->command === [...$artisan, 'backup:clean']);
    } else {
        Process::assertDidntRun(fn (PendingProcess $process): bool => $process->command === [...$artisan, 'backup:clean']);
    }

    expect($event->exitCode)->toBe($expectedExitCode);
})->with([
    'both commands succeed' => [0, 0, 0],
    'backup fails' => [1, 0, 1],
    'cleanup fails' => [0, 1, 1],
]);
