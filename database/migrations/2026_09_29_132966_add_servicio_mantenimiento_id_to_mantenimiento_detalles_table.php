<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('mantenimiento_detalles', function (Blueprint $table) {
            $table->foreignId('servicio_mantenimiento_id')
                  ->after('mantenimiento_id')
                  ->constrained('servicios_mantenimiento')
                  ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mantenimiento_detalles', function (Blueprint $table) {
            //
        });
    }
};
