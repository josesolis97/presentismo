<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Asigna el objetivo del empleado a todas sus programaciones existentes sin objetivo
        DB::statement('
            UPDATE programacion_turnos pt
            SET objetivo_id = e."objetivoId"
            FROM empleados e
            WHERE pt.empleado_id = e.id
              AND e."objetivoId" IS NOT NULL
              AND pt.objetivo_id IS NULL
        ');
    }

    public function down(): void
    {
        // No se revierte — sería imposible distinguir qué fue backfill y qué fue asignado a mano
    }
};
