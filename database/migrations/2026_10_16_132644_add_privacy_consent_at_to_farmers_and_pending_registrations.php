<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// When the farmer agreed to the privacy notice (RA 10173) on a registration form; set by FarmerHelper::profileFromRequest.
// Farmers registered before this column existed keep NULL; their consent is on the signed paper form.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['farmers', 'pending_registrations'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->timestamp('privacy_consent_at')->nullable()->after('date_of_payment');
            });
        }
    }

    public function down(): void
    {
        foreach (['farmers', 'pending_registrations'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('privacy_consent_at');
            });
        }
    }
};
