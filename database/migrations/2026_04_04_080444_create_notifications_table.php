<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('type', 50);
            $table->string('title', 150);
            $table->text('message');
            $table->string('link', 255)->nullable();
            $table->enum('for_role', ['admin', 'collector', 'farmer', 'all'])->default('admin');
            $table->unsignedBigInteger('for_user_id')->nullable();
            $table->integer('ref_id')->nullable();
            $table->tinyInteger('is_read')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index('for_user_id');
            $table->index(['is_read', 'for_role'], 'idx_is_read_role');
            $table->index(['for_user_id', 'is_read'], 'idx_for_user_read');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};