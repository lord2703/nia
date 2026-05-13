<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farmers', function (Blueprint $table) {
            $table->id();
            $table->string('farmer_id', 20)->unique();
            $table->string('name', 100);
            $table->string('irrigation_area', 50);
            $table->string('contact', 20);
            $table->string('email', 100)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->text('address')->nullable();
            $table->decimal('farm_size', 10, 2)->nullable();
            $table->enum('crop_type', ['Rice', 'Corn', 'Vegetables', 'Mixed'])->nullable();
            $table->text('notes')->nullable();
            $table->string('civil_status', 20)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('education', 100)->nullable();
            $table->string('spouse_name', 100)->nullable();
            $table->tinyInteger('num_children')->nullable();
            $table->string('birthplace', 150)->nullable();
            $table->string('tenurial_status', 50)->nullable();
            $table->string('position_in_ia', 100)->nullable();
            $table->string('owner_name', 100)->nullable();
            $table->string('owner_address', 200)->nullable();
            $table->decimal('membership_fee_paid', 10, 2)->nullable();
            $table->string('receipt_no', 50)->nullable();
            $table->date('date_of_payment')->nullable();
            $table->enum('status', ['Active', 'Inactive'])->default('Active');
            $table->decimal('total_paid', 10, 2)->default(0.00);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farmers');
    }
};