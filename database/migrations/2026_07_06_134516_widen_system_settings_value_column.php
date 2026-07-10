<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // TEXT caps at ~64KB — enough for most small QR PNGs, but LONGTEXT
        // gives headroom for a higher-resolution upload without silently
        // truncating. Stored as base64 (not a file path) because this app
        // is deployed on Vercel, whose serverless functions have an
        // ephemeral filesystem — an uploaded file would very likely be
        // wiped on the next cold start / deployment. A DB column persists
        // regardless of hosting platform.
        DB::statement('ALTER TABLE system_settings MODIFY setting_value LONGTEXT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE system_settings MODIFY setting_value TEXT NULL');
    }
};