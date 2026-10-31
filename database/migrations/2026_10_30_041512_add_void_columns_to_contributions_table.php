<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Receipts are voided instead of deleted (Admin\ContributionController::void, Collector\OverdueController::void):
// the row stays with status "Voided" and who/when/why, so the record of every issued receipt is kept.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contributions', function (Blueprint $table) {
            $table->enum('status', ['Paid', 'Pending', 'Overdue', 'Voided'])->default('Paid')->change();
            $table->text('void_reason')->nullable()->after('remarks');
            $table->foreignId('voided_by')->nullable()->after('void_reason')->constrained('admin_users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable()->after('voided_by');
        });
    }

    public function down(): void
    {
        // Voided rows have no place in the old status list; they go back to being deleted.
        DB::table('contributions')->where('status', 'Voided')->delete();

        Schema::table('contributions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('voided_by');
            $table->dropColumn(['void_reason', 'voided_at']);
            $table->enum('status', ['Paid', 'Pending', 'Overdue'])->default('Paid')->change();
        });
    }
};
