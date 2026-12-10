<?php

use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\Notifications\Notifiable;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;

test('the standard cleanup keeps four regular backups in the 49-day window', function (): void {
    $this->travelTo(Date::parse('2027-01-10 03:35:00', 'UTC'));
    $disk = Storage::fake('backup-r2');
    $retainedArchives = [
        'va-tracker/prod/2026-11-29-03-30-00.zip',
        'va-tracker/prod/2026-12-13-03-30-00.zip',
        'va-tracker/prod/2026-12-27-03-30-00.zip',
        'va-tracker/prod/2027-01-10-03-30-00.zip',
    ];
    $expiredArchive = 'va-tracker/prod/2026-11-15-03-30-00.zip';

    foreach ([...$retainedArchives, $expiredArchive] as $archive) {
        $disk->put($archive, 'backup');
    }

    $this->artisan('backup:clean')->assertSuccessful();

    $disk->assertExists($retainedArchives);
    $disk->assertMissing($expiredArchive);
});

test('a failed database backup sends a mail notification', function (): void {
    config([
        'database.connections.mysql' => null,
        'backup.notifications.mail.to' => 'operator@example.com',
    ]);
    Notification::fake();

    $this->artisan('backup:run', ['--only-db' => true])->assertFailed();

    Notification::assertSentTo(new Notifiable, BackupHasFailedNotification::class,
        fn (BackupHasFailedNotification $notification, array $channels): bool => $channels === ['mail'],
    );
});
