<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('irrigation_systems', function (Blueprint $table) {
            $table->id();
            $table->string('system_name', 150);
            $table->string('location', 200);
            $table->string('region', 50);
            $table->decimal('service_area', 10, 2)->nullable();
            $table->enum('status', ['operational', 'maintenance', 'inactive'])->default('operational');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('irrigation_systems');
    }
};