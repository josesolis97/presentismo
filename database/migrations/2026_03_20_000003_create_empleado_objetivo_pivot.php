<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empleado_objetivo', function (Blueprint $table) {
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
            $table->foreignId('objetivo_id')->constrained('objetivos')->cascadeOnDelete();
            $table->primary(['empleado_id', 'objetivo_id']);
        });

        // Backfill: migrar el objetivo actual de cada empleado a la pivot
        DB::statement('
            INSERT INTO empleado_objetivo (empleado_id, objetivo_id)
            SELECT id, "objetivoId"
            FROM empleados
            WHERE "objetivoId" IS NOT NULL
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('empleado_objetivo');
    }
};
