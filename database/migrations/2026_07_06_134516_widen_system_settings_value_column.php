<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // LONGTEXT so the base64 GCash QR image saved by SettingController::uploadGcashQr() fits.
        DB::statement('ALTER TABLE system_settings MODIFY setting_value LONGTEXT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE system_settings MODIFY setting_value TEXT NULL');
    }
};