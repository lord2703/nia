<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collector_areas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('collector_id');
            $table->string('area_code', 20);
            $table->timestamp('assigned_at')->useCurrent();

            $table->unique(['collector_id', 'area_code'], 'uq_collector_area');
            $table->foreign('collector_id')->references('id')->on('admin_users')->onDelete('cascade');
            $table->foreign('area_code')->references('area_code')->on('irrigation_areas')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collector_areas');
    }
};