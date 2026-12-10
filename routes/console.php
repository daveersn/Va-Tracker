<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): bool {
    $deployLock = fopen(Config::string('backup.deploy_lock'), 'c');

    if ($deployLock === false) {
        return false;
    }

    try {
        $artisan = [PHP_BINARY, base_path('artisan'), '--no-interaction'];
        $writeOutput = fn (string $type, string $output): int|false => fwrite($type === 'err' ? STDERR : STDOUT, $output);

        return flock($deployLock, LOCK_EX)
            && Process::forever()->run([...$artisan, 'backup:run', '--only-db'], $writeOutput)->successful()
            && Process::forever()->run([...$artisan, 'backup:clean'], $writeOutput)->successful();
    } finally {
        fclose($deployLock);
    }
})
    ->name('database-backup')
    ->sundays()
    ->at('03:30')
    ->timezone('UTC')
    ->environments(['production'])
    ->evenInMaintenanceMode()
    ->when(function (): bool {
        $daysSinceFirstBackup = (int) Date::parse('2026-12-13', 'UTC')->diffInDays(now('UTC')->startOfDay());

        return Config::boolean('backup.enabled') && $daysSinceFirstBackup >= 0 && $daysSinceFirstBackup % 14 === 0;
    });
