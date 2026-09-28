<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farmers', function (Blueprint $table) {
            // Membership fee state, separate from the Active/Inactive 'status' column.
            // Paid = fee recorded; Pending = no fee yet; Overdue = set by membership:check-overdue.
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