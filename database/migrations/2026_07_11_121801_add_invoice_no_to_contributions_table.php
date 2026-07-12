<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contributions', function (Blueprint $table) {
            // Separate from receipt_no (which follows your C001, C002...
            // sequence). This mirrors the pre-printed serial number found
            // on physical BIR-registered receipts (e.g. "0022140") — a
            // straight sequential counter, not tied to the C### format.
            $table->string('invoice_no', 20)->nullable()->unique()->after('receipt_no');
        });
    }

    public function down(): void
    {
        Schema::table('contributions', function (Blueprint $table) {
            $table->dropColumn('invoice_no');
        });
    }
};