<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programacion_turnos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
            $table->foreignId('turno_id')->constrained('turnos')->restrictOnDelete();
            $table->date('fecha');
            $table->text('observacion')->nullable();
            $table->string('estado', 20)->default('programado'); // programado|aplicado|cancelado
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Índice parcial único: un solo turno activo por empleado+fecha
        DB::statement(
            "CREATE UNIQUE INDEX programacion_turnos_activo_unique
             ON programacion_turnos (empleado_id, fecha)
             WHERE estado != 'cancelado'"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('programacion_turnos');
    }
};
