<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The blanks in the wording of BFIA's paper application: the association's name, the applicant's and the
// committee chairman's names on the signature lines, and the date of the board meeting that approved it.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['farmers', 'pending_registrations'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('association_name', 100)->nullable()->after('land_parcels');
                $t->string('applicant_signature', 100)->nullable()->after('association_name');
                $t->string('recommended_by', 100)->nullable()->after('applicant_signature');
                $t->date('board_meeting_date')->nullable()->after('recommended_by');
            });
        }
    }

    public function down(): void
    {
        foreach (['farmers', 'pending_registrations'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn(['association_name', 'applicant_signature', 'recommended_by', 'board_meeting_date']);
            });
        }
    }
};
