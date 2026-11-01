<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The parts of BFIA's paper membership form that had nowhere to go. land_parcels holds the rows of its
// "Listahan sang duta nga gina-uma" table as JSON. All nullable, so existing members simply have them blank.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['farmers', 'pending_registrations'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedTinyInteger('spouse_age')->nullable()->after('spouse_name');
                $t->string('other_livelihood', 150)->nullable()->after('occupation');
                $t->boolean('sahi_aktwal')->nullable()->after('tenurial_status');
                $t->boolean('sahi_ginasuhulan')->nullable()->after('sahi_aktwal');
                $t->text('land_parcels')->nullable()->after('farm_size');
            });
        }
    }

    public function down(): void
    {
        foreach (['farmers', 'pending_registrations'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn(['spouse_age', 'other_livelihood', 'sahi_aktwal', 'sahi_ginasuhulan', 'land_parcels']);
            });
        }
    }
};
