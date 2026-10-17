<?php

// Database backups made by App\Services\DatabaseBackup (php artisan backup:run, scheduled in routes/console.php).
return [

    // Files go to storage/app/private/backups on the "local" disk; keep this folder on a persistent volume.
    'disk' => 'local',
    'path' => 'backups',

    // How many of the newest backups to keep; older ones are deleted after each successful backup.
    'keep' => (int) (env('BACKUP_KEEP') ?: 14),

    // Backups are encrypted (AES-256). BACKUP_KEY is a separate key so APP_KEY can change without
    // making old backups unreadable; generate one with "php artisan key:generate --show".
    // Store it in a password manager: a backup cannot be restored without it.
    // "BACKUP_KEY=" left empty in .env counts as not set.
    'key' => env('BACKUP_KEY') ?: env('APP_KEY'),

    // Tables that only hold temporary data and are left out of backups.
    'skip_tables' => ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'],

];
