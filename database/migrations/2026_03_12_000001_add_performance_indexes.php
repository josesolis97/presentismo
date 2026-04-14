<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── FICHADAS ──────────────────────────────────────────────────────
        // NOTE: (empleado_id, fecha) is already covered by the partial unique index
        //       fichadas_activo_unique — no duplicate composite index added.
        Schema::table('fichadas', function (Blueprint $table) {
            $table->index('estado_registro', 'idx_fichadas_estado_registro');
            $table->index('fecha', 'idx_fichadas_fecha');
        });

        // ── PROGRAMACION_TURNOS ───────────────────────────────────────────
        // NOTE: (empleado_id, fecha) is already covered by the partial unique index
        //       programacion_turnos_activo_unique — no duplicate composite index added.
        Schema::table('programacion_turnos', function (Blueprint $table) {
            $table->index('estado', 'idx_programacion_turnos_estado');
            $table->index('fecha', 'idx_programacion_turnos_fecha');
        });

        // ── AUSENCIAS ─────────────────────────────────────────────────────
        // NOTE: empleado_id already has an index auto-created by foreignId()->constrained()
        Schema::table('ausencias', function (Blueprint $table) {
            $table->index(['fecha_inicio', 'fecha_fin'], 'idx_ausencias_fecha_inicio_fecha_fin');
            $table->index('estado', 'idx_ausencias_estado');
        });

        // ── FERIADOS ──────────────────────────────────────────────────────
        // NOTE: index(['fecha', 'activo']) already exists — nothing to add here.

        // ── LOGS_FICHAJES ─────────────────────────────────────────────────
        // NOTE: index(['empleado_id', 'created_at']) and index(['fichada_id']) already exist.

        // ── EMPLEADOS ─────────────────────────────────────────────────────
        Schema::table('empleados', function (Blueprint $table) {
            $table->index('activo', 'idx_empleados_activo');
        });
    }

    public function down(): void
    {
        Schema::table('fichadas', function (Blueprint $table) {
            $table->dropIndex('idx_fichadas_estado_registro');
            $table->dropIndex('idx_fichadas_fecha');
        });

        Schema::table('programacion_turnos', function (Blueprint $table) {
            $table->dropIndex('idx_programacion_turnos_estado');
            $table->dropIndex('idx_programacion_turnos_fecha');
        });

        Schema::table('ausencias', function (Blueprint $table) {
            $table->dropIndex('idx_ausencias_fecha_inicio_fecha_fin');
            $table->dropIndex('idx_ausencias_estado');
        });

        Schema::table('empleados', function (Blueprint $table) {
            $table->dropIndex('idx_empleados_activo');
        });
    }
};
