<?php

namespace App\Console\Commands;

use App\Helpers\AuditHelper;
use App\Mail\BackupCopy;
use App\Models\AdminUser;
use App\Models\Notification;
use App\Models\SystemSetting;
use App\Services\DatabaseBackup;
use App\Support\ErrorAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

// Scheduled daily in routes/console.php; also run by "Back Up Now" on the Settings page.
class BackupRun extends Command
{
    protected $signature = 'backup:run {--email : Also email the encrypted file to active admins as an off-site copy}';

    protected $description = 'Make an encrypted, verified backup of the database and delete the oldest ones';

    // Larger attachments are often rejected by mail servers; the file can still be downloaded from Settings.
    const EMAIL_LIMIT_BYTES = 8 * 1024 * 1024;

    public function handle(DatabaseBackup $backup): int
    {
        try {
            $name   = $backup->create();
            $tables = $backup->verify($name);
        } catch (\Throwable $e) {
            Log::error('Database backup failed: ' . $e->getMessage());
            ErrorAlert::send($e);
            // Shows in the admin notification bell (Admin\NotificationController).
            Notification::create([
                'type'       => 'backup_failed',
                'title'      => 'Database Backup Failed',
                'message'    => 'The automatic backup did not complete: ' . $e->getMessage(),
                'link'       => 'admin/settings',
                'for_role'   => 'admin',
                'created_at' => now(),
            ]);
            $this->error('Backup failed: ' . $e->getMessage());
            return self::FAILURE;
        }

        $emailed = $this->option('email') ? $this->emailCopy($backup, $name) : 0;

        AuditHelper::log('Database Backup', 'Settings',
            "Created backup {$name} ({$tables} tables)" . ($emailed ? ", emailed to {$emailed} admin(s)" : '') . '.', null);

        $this->info("Backup saved: {$name} ({$tables} tables, verified)" . ($emailed ? ", emailed to {$emailed} admin(s)." : '.'));
        return self::SUCCESS;
    }

    // Controlled by "Email weekly backup to admins" on the Settings page.
    private function emailCopy(DatabaseBackup $backup, string $name): int
    {
        if (SystemSetting::get('backup_email', '0') !== '1') {
            return 0;
        }

        $path = $backup->absolutePath($name);
        if (filesize($path) > self::EMAIL_LIMIT_BYTES) {
            Log::warning("Backup {$name} is too large to email; download it from Settings instead.");
            return 0;
        }

        $sent = 0;
        foreach (AdminUser::where('role', 'admin')->where('status', 'active')->whereNotNull('email')->pluck('email') as $email) {
            try {
                Mail::to($email)->send(new BackupCopy($name, $path));
                $sent++;
            } catch (\Throwable $e) {
                Log::warning("Backup email to {$email} failed: " . $e->getMessage());
            }
        }

        return $sent;
    }
}
