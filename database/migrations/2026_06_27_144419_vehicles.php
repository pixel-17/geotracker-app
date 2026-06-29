<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('plate', 20)->unique();
            $table->string('brand', 80);
            $table->string('model', 80);
            $table->unsignedSmallInteger('year');
            $table->unsignedSmallInteger('capacity')->comment('Capacidad en toneladas');
            $table->enum('status', ['activo', 'inactivo', 'mantenimiento'])->default('activo');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('plate');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};