<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_resets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('token', 255);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('expires_at');

            $table->foreign('user_id')->references('id')->on('admin_users')->onDelete('cascade');
            $table->index('token', 'idx_token');
            $table->index('expires_at', 'idx_expires');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_resets');
    }
};