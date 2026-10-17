<?php

namespace App\Services;

use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

// Used by the backup:run / backup:verify / backup:restore commands and the Backups card on Settings.
// A backup is the whole MySQL database as SQL, gzip-compressed and encrypted with config('backup.key').
// Written in PHP (no mysqldump) so it works on hosts without MySQL client tools.
class DatabaseBackup
{
    const HEADER = '-- BFIA Portal database backup';
    const FOOTER = '-- END OF BACKUP';

    // Creates a new backup, checks it can be read back, then deletes the oldest ones. Returns the file name.
    public function create(): string
    {
        $sql = $this->dumpSql();
        $name = 'bfia-backup-' . now()->format('Y-m-d_His') . '.sql.gz.enc';

        $this->disk()->put($this->path($name), $this->encrypter()->encryptString(gzencode($sql, 9)));

        $this->verify($name);
        $this->prune();

        return $name;
    }

    // Decrypts and unpacks a backup and checks it is complete; returns how many tables it holds.
    public function verify(string $name): int
    {
        return $this->checkedTableCount($this->readSql($name), $name);
    }

    // Replaces every table in the current database with the backup's contents.
    public function restore(string $name): void
    {
        $sql = $this->readSql($name);
        $this->checkedTableCount($sql, $name);

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            // dumpSql() writes exactly one statement per line.
            foreach (explode("\n", $sql) as $line) {
                if ($line !== '' && !str_starts_with($line, '--')) {
                    DB::unprepared($line);
                }
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    /** @return array<int, array{name: string, size: int, time: int}> newest first */
    public function list(): array
    {
        $files = [];
        foreach ($this->disk()->files(config('backup.path')) as $file) {
            $name = basename($file);
            if ($this->isBackupName($name)) {
                $files[] = ['name' => $name, 'size' => $this->disk()->size($file), 'time' => $this->disk()->lastModified($file)];
            }
        }
        usort($files, fn($a, $b) => strcmp($b['name'], $a['name']));

        return $files;
    }

    // Absolute path for downloads; null when the name is not one of our backup files.
    public function absolutePath(string $name): ?string
    {
        return $this->isBackupName($name) && $this->disk()->exists($this->path($name))
            ? $this->disk()->path($this->path($name))
            : null;
    }

    public function isBackupName(string $name): bool
    {
        return (bool) preg_match('/^bfia-backup-\d{4}-\d{2}-\d{2}_\d{6}\.sql\.gz\.enc$/', $name);
    }

    private function checkedTableCount(string $sql, string $name): int
    {
        if (!str_starts_with($sql, self::HEADER) || !str_ends_with(rtrim($sql), self::FOOTER)) {
            throw new RuntimeException("{$name} is incomplete or not a BFIA backup.");
        }

        return substr_count($sql, "\nCREATE TABLE ");
    }

    private function prune(): void
    {
        foreach (array_slice($this->list(), max(1, config('backup.keep'))) as $old) {
            $this->disk()->delete($this->path($old['name']));
        }
    }

    private function dumpSql(): string
    {
        $pdo   = DB::connection()->getPdo();
        $skip  = config('backup.skip_tables');
        $lines = [self::HEADER . ' — ' . now()->toIso8601String() . ' — database ' . DB::connection()->getDatabaseName()];

        $tables = array_map(fn($row) => array_values((array) $row)[0], DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"));

        foreach ($tables as $table) {
            if (in_array($table, $skip, true)) {
                continue;
            }
            $create = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
            $lines[] = "DROP TABLE IF EXISTS `{$table}`;";
            $lines[] = preg_replace('/\s*\n\s*/', ' ', $create['Create Table']) . ';';

            foreach (DB::table($table)->orderByRaw('1')->lazy(500)->chunk(200) as $chunk) {
                $values = [];
                foreach ($chunk as $row) {
                    $values[] = '(' . implode(',', array_map(
                        // quote() also escapes line breaks, which keeps each statement on one line.
                        fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v),
                        (array) $row
                    )) . ')';
                }
                $columns = '`' . implode('`,`', array_keys((array) $chunk->first())) . '`';
                $lines[] = "INSERT INTO `{$table}` ({$columns}) VALUES " . implode(',', $values) . ';';
            }
        }

        $lines[] = self::FOOTER;
        return implode("\n", $lines) . "\n";
    }

    private function readSql(string $name): string
    {
        if (!$this->isBackupName($name) || !$this->disk()->exists($this->path($name))) {
            throw new RuntimeException("Backup {$name} was not found.");
        }

        try {
            $sql = gzdecode($this->encrypter()->decryptString($this->disk()->get($this->path($name))));
        } catch (\Throwable $e) {
            throw new RuntimeException("{$name} could not be decrypted. Check that BACKUP_KEY is the key used when it was made.");
        }
        if ($sql === false) {
            throw new RuntimeException("{$name} is damaged and could not be unpacked.");
        }

        return $sql;
    }

    private function encrypter(): Encrypter
    {
        $key = (string) config('backup.key');
        if ($key === '') {
            throw new RuntimeException('No backup key: set BACKUP_KEY (or APP_KEY) in .env.');
        }
        if (Str::startsWith($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        return new Encrypter($key, 'aes-256-cbc');
    }

    private function disk()
    {
        return Storage::disk(config('backup.disk'));
    }

    private function path(string $name): string
    {
        return config('backup.path') . '/' . $name;
    }
}
