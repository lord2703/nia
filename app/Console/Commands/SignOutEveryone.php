<?php

namespace App\Console\Commands;

use App\Helpers\AuditHelper;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

// Incident step in docs/security.md: ends every staff session at once (e.g. after a password leak),
// so everyone has to sign in again.
class SignOutEveryone extends Command
{
    protected $signature = 'security:sign-out-everyone {--force : Skip the confirmation question}';

    protected $description = 'End every signed-in session so all staff must sign in again';

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('Sign out every staff member now?')) {
            return self::FAILURE;
        }

        $driver = config('session.driver');
        if ($driver === 'database') {
            $count = DB::table(config('session.table', 'sessions'))->delete();
        } elseif ($driver === 'file') {
            $files = File::files(config('session.files'));
            $count = count(array_filter($files, fn ($f) => $f->getFilename() !== '.gitignore' && File::delete($f->getPathname())));
        } else {
            $this->error("Session driver \"{$driver}\" is not supported here; change APP_KEY to end all sessions instead.");
            return self::FAILURE;
        }

        AuditHelper::log('Sign Out Everyone', 'Security', "Ended {$count} session(s) from the command line.", null);
        $this->info("Ended {$count} session(s). Everyone must sign in again.");
        return self::SUCCESS;
    }
}
