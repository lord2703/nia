<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('username', 50);
            $table->string('ip_address', 45);
            $table->string('user_agent', 255)->nullable();
            $table->enum('login_status', ['success', 'failed']);
            $table->timestamp('login_time')->useCurrent();

            $table->foreign('user_id')->references('id')->on('admin_users')->onDelete('set null');
            $table->index(['user_id', 'login_time'], 'idx_user_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_logs');
    }
};