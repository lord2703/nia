<?php

namespace Tests\Feature;

use App\Mail\ErrorAlertMail;
use App\Models\Farmer;
use App\Services\DatabaseBackup;
use App\Support\ErrorAlert;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// DatabaseMigrations instead of RefreshDatabase: a restore drops and recreates tables, which a test transaction can't wrap.
class BackupTest extends TestCase
{
    use DatabaseMigrations;

    public function test_backup_is_encrypted_verified_and_restores_the_data(): void
    {
        Storage::fake('local');
        $this->makeFarmer('F001', ['notes' => "Line one\nLine two with 'quotes' and \\ backslash"]);

        $this->artisan('backup:run')->assertSuccessful();
        $backup = app(DatabaseBackup::class);
        $name = $backup->list()[0]['name'];

        $raw = Storage::disk('local')->get("backups/{$name}");
        $this->assertStringNotContainsString('Juan Dela Cruz', $raw);
        $this->assertStringNotContainsString('Juan Dela Cruz', (string) @gzdecode($raw));

        Farmer::query()->delete();
        $this->makeFarmer('F999');

        $this->artisan('backup:restore', ['file' => $name, '--force' => true])->assertSuccessful();
        $this->assertSame(['F001'], Farmer::pluck('farmer_id')->all());
        $this->assertSame("Line one\nLine two with 'quotes' and \\ backslash", Farmer::find('F001')->notes);
        $this->artisan('backup:verify')->assertSuccessful();
    }

    public function test_old_backups_are_pruned_and_tampered_files_are_rejected(): void
    {
        Storage::fake('local');
        config(['backup.keep' => 2]);
        $this->makeFarmer();

        foreach (['2026-01-01_010000', '2026-01-02_010000', '2026-01-03_010000'] as $stamp) {
            Storage::disk('local')->put("backups/bfia-backup-{$stamp}.sql.gz.enc", 'old');
        }
        $this->artisan('backup:run')->assertSuccessful();

        $names = array_column(app(DatabaseBackup::class)->list(), 'name');
        $this->assertCount(2, $names);
        $this->assertSame('bfia-backup-2026-01-03_010000.sql.gz.enc', $names[1]);

        $this->artisan('backup:verify', ['file' => $names[1]])->assertFailed();
        $this->artisan('backup:restore', ['file' => $names[1], '--force' => true])->assertFailed();
    }

    public function test_settings_page_lists_backups_and_downloads_only_backup_files(): void
    {
        Storage::fake('local');
        $this->makeFarmer();
        $this->actingAsStaff('admin');

        $this->post('/admin/settings/backup')->assertRedirect('/admin/settings?tab=backups')->assertSessionHas('backup_msg', 'Backup created and verified.');
        $name = app(DatabaseBackup::class)->list()[0]['name'];

        $this->get('/admin/settings')->assertOk()->assertSee($name);
        $this->get("/admin/settings/backup/{$name}")->assertOk()->assertDownload($name);
        $this->get('/admin/settings/backup/..%2F..%2F.env')->assertNotFound();
        $this->get('/admin/settings/backup/laravel.log')->assertNotFound();
    }

    public function test_error_alert_is_emailed_once_per_half_hour(): void
    {
        Mail::fake();
        Cache::store('file')->flush(); // the half-hour throttle lives in the file cache
        config(['app.error_alert_email' => 'dev@example.com']);
        $error = new \RuntimeException('Something broke');

        ErrorAlert::send($error);
        ErrorAlert::send($error);
        Mail::assertSent(ErrorAlertMail::class, 1);

        config(['app.error_alert_email' => null]);
        ErrorAlert::send(new \LogicException('Other'));
        Mail::assertSent(ErrorAlertMail::class, 1);
    }
}
