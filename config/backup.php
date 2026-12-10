<?php

use Spatie\Backup\Notifications\Notifiable;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\CleanupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\CleanupWasSuccessfulNotification;
use Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy;

return [
    'enabled' => env('DB_BACKUP_ENABLED', false),
    'deploy_lock' => dirname(base_path()).'/.deploy/deploy.lock',
    'log_channel' => 'stack',

    'backup' => [
        'name' => 'va-tracker/prod',
        'source' => [
            'files' => [
                'include' => [],
                'exclude' => [],
                'relative_path' => null,
            ],
            'databases' => ['mysql'],
        ],
        'destination' => [
            'disks' => ['backup-r2'],
        ],
        'encryption' => 'none',
    ],

    'notifications' => [
        'notifiable' => Notifiable::class,
        'notifications' => [
            BackupHasFailedNotification::class => ['mail'],
            BackupWasSuccessfulNotification::class => [],
            CleanupHasFailedNotification::class => ['mail'],
            CleanupWasSuccessfulNotification::class => [],
        ],
        'mail' => [
            'to' => array_filter([env('BACKUP_NOTIFICATION_EMAIL')]),
        ],
    ],

    'monitor_backups' => [],

    'cleanup' => [
        'strategy' => DefaultStrategy::class,
        'default_strategy' => [
            'keep_all_backups_for_days' => 49,
            'keep_daily_backups_for_days' => 0,
            'keep_weekly_backups_for_weeks' => 0,
            'keep_monthly_backups_for_months' => 0,
            'keep_yearly_backups_for_years' => 0,
            'delete_oldest_backups_when_using_more_megabytes_than' => null,
        ],
    ],
];
