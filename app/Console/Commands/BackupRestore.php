<?php

namespace App\Console\Commands;

use App\Helpers\AuditHelper;
use App\Services\DatabaseBackup;
use Illuminate\Console\Command;

// Recovery step in docs/backup-and-recovery.md. Put the site in maintenance mode (php artisan down) first.
class BackupRestore extends Command
{
    protected $signature = 'backup:restore {file : Backup file name in storage/app/private/backups} {--force : Skip the confirmation question}';

    protected $description = 'Replace the current database with a backup';

    public function handle(DatabaseBackup $backup): int
    {
        $name = basename($this->argument('file'));

        if (!$this->option('force') && !$this->confirm("This REPLACES all current data with {$name}. Continue?")) {
            $this->info('Cancelled.');
            return self::FAILURE;
        }

        try {
            $backup->restore($name);
        } catch (\Throwable $e) {
            $this->error('Restore failed: ' . $e->getMessage());
            return self::FAILURE;
        }

        AuditHelper::log('Restore Backup', 'Settings', "Database restored from {$name}.", null);
        $this->info("Database restored from {$name}. Run \"php artisan migrate --force\" if the backup is older than the current code.");
        return self::SUCCESS;
    }
}
