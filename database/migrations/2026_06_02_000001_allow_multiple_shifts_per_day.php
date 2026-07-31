<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Remove the one-shift-per-day constraint.
        // Overlap validation is now handled in application logic.
        DB::statement('DROP INDEX IF EXISTS programacion_turnos_activo_unique');
    }

    public function down(): void
    {
        DB::statement(
            "CREATE UNIQUE INDEX programacion_turnos_activo_unique
             ON programacion_turnos (empleado_id, fecha)
             WHERE estado != 'cancelado'"
        );
    }
};
