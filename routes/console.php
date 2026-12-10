<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn (): bool => Artisan::call('backup:run', ['--only-db' => true]) === 0
    && Artisan::call('backup:clean') === 0)
    ->name('database-backup')
    ->sundays()
    ->at('03:30')
    ->timezone('UTC')
    ->environments(['production'])
    ->when(fn (): bool => Config::boolean('backup.enabled')
        && Date::parse('2026-12-13', 'UTC')->diffInDays(now('UTC')->startOfDay()) % 14 === 0);
