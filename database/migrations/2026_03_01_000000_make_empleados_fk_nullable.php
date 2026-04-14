<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El Excel de Personal no incluye turno.
     * turnoId, sectorId, cargoId pasan a nullable para permitir la importación
     * sin requerir todos los datos de configuración previos.
     */
    public function up(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->unsignedBigInteger('turnoId')->nullable()->change();
            $table->unsignedBigInteger('sectorId')->nullable()->change();
            $table->unsignedBigInteger('cargoId')->nullable()->change();
            $table->date('fechaIngreso')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('empleados', function (Blueprint $table) {
            $table->unsignedBigInteger('turnoId')->nullable(false)->change();
            $table->unsignedBigInteger('sectorId')->nullable(false)->change();
            $table->unsignedBigInteger('cargoId')->nullable(false)->change();
            $table->date('fechaIngreso')->nullable(false)->change();
        });
    }
};
