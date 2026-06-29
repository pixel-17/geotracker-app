<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->json('geojson')->nullable()->comment('Trazo de calles en formato GeoJSON');
            $table->date('scheduled_date');
            $table->time('start_time');
            $table->time('estimated_end_time')->nullable();
            $table->enum('status', ['programada', 'en_progreso', 'completada', 'cancelada'])->default('programada');
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->timestamp('started_at')->nullable()->comment('Cuándo el chofer inició realmente');
            $table->timestamp('completed_at')->nullable()->comment('Cuándo se completó realmente');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['scheduled_date', 'status']);
            $table->index('vehicle_id');
            $table->index('driver_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routes');
    }
};