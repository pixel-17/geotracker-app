<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gps_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained('routes')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed', 5, 2)->default(0)->comment('km/h');
            $table->unsignedSmallInteger('accuracy')->default(0)->comment('Precisión GPS en metros');
            $table->unsignedSmallInteger('heading')->nullable()->comment('Dirección 0-360 grados');
            $table->timestamp('recorded_at');

            // Índice compuesto: consultas de última posición por ruta son O(log n)
            $table->index(['route_id', 'recorded_at']);
            $table->index(['vehicle_id', 'recorded_at']);
            $table->index('recorded_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gps_locations');
    }
};