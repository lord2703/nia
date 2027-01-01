<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The blanks in step 2 of the membership form (Kasugtanan sa Pagpamiembro). Its other blanks repeat step 1.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['farmers', 'pending_registrations'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->date('agreement_date')->nullable()->after('board_meeting_date');
                $t->string('agreement_town', 100)->nullable()->after('agreement_date');
                $t->string('irrigation_system', 100)->nullable()->after('agreement_town');
                $t->string('spouse_signature', 100)->nullable()->after('irrigation_system');
                $t->string('witness_signature', 100)->nullable()->after('spouse_signature');
            });
        }
    }

    public function down(): void
    {
        foreach (['farmers', 'pending_registrations'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn(['agreement_date', 'agreement_town', 'irrigation_system', 'spouse_signature', 'witness_signature']);
            });
        }
    }
};
