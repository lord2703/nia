<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Change num_children from TINYINT (max 127) to SMALLINT (max 65535)
        // on both farmers and pending_registrations tables.
        Schema::table('farmers', function (Blueprint $table) {
            $table->unsignedSmallInteger('num_children')->nullable()->change();
        });

        Schema::table('pending_registrations', function (Blueprint $table) {
            $table->unsignedSmallInteger('num_children')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('farmers', function (Blueprint $table) {
            $table->tinyInteger('num_children')->nullable()->change();
        });
        Schema::table('pending_registrations', function (Blueprint $table) {
            $table->tinyInteger('num_children')->nullable()->change();
        });
    }
};