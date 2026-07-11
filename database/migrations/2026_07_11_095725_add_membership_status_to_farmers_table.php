<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farmers', function (Blueprint $table) {
            // Separate from the existing 'status' column (Active/Inactive,
            // which tracks whether the farmer is an active member at all).
            // This one specifically tracks the membership FEE:
            // - Paid:    a fee amount was recorded at registration
            // - Pending: no fee recorded yet, still within the grace period
            // - Overdue: no fee recorded, grace period has passed
            $table->enum('membership_status', ['Paid', 'Pending', 'Overdue'])
                ->default('Pending')
                ->after('membership_fee_paid');
        });
    }

    public function down(): void
    {
        Schema::table('farmers', function (Blueprint $table) {
            $table->dropColumn('membership_status');
        });
    }
};