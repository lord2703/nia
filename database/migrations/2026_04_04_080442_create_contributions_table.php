<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contributions', function (Blueprint $table) {
            $table->id();
            $table->string('receipt_no', 20)->unique();
            $table->string('farmer_id', 20);
            $table->date('contribution_date');
            $table->decimal('amount', 10, 2)->default(0.00);
            $table->enum('status', ['Paid', 'Pending', 'Overdue'])->default('Paid');
            $table->string('payment_method', 50)->nullable();
            $table->text('remarks')->nullable();
            $table->string('cropping_season', 50)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->foreign('farmer_id')->references('farmer_id')->on('farmers')->onDelete('cascade');
            $table->foreign('recorded_by')->references('id')->on('admin_users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('admin_users')->onDelete('set null');
            $table->index('cropping_season');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contributions');
    }
};