<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackup;
use Illuminate\Console\Command;

// Lists the backups and checks one can be decrypted and is complete. Part of the restore test in docs/backup-and-recovery.md.
class BackupVerify extends Command
{
    protected $signature = 'backup:verify {file? : Backup file name (defaults to the newest)}';

    protected $description = 'List backups and check that one can be decrypted and is complete';

    public function handle(DatabaseBackup $backup): int
    {
        $files = $backup->list();
        if (!$files) {
            $this->warn('No backups yet. Run: php artisan backup:run');
            return self::FAILURE;
        }

        $this->table(['File', 'Size (KB)', 'Made'], array_map(fn($f) => [
            $f['name'], number_format($f['size'] / 1024, 1), date('Y-m-d H:i', $f['time']),
        ], $files));

        $name = $this->argument('file') ?: $files[0]['name'];
        try {
            $tables = $backup->verify($name);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info("{$name} is readable and complete ({$tables} tables).");
        return self::SUCCESS;
    }
}
