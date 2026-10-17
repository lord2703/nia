<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // This file was renamed from 2026_09_28_000000_...; a database that ran it under the old
        // name already has the column, so skip instead of failing on "duplicate column".
        if (Schema::hasColumn('notifications', 'deleted_at')) {
            return;
        }

        Schema::table('notifications', function (Blueprint $table) {
            // Soft delete: a dismissed alert keeps its row, so the notification controllers
            // (which check for an existing row per ref_id) don't recreate it on the next poll.
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('notifications', 'deleted_at')) {
            return;
        }

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
