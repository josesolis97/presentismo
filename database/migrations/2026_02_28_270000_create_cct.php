<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── CONVENIOS ──────────────────────────────────────────────────
        Schema::create('convenios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->text('descripcion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // ── REGLAS DE HORAS EXTRA ──────────────────────────────────────
        Schema::create('reglas_horas_extras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('convenio_id')
                  ->constrained('convenios')
                  ->cascadeOnDelete();
            $table->string('nombre', 200);
            // tipo_dia: laboral | sabado | domingo | feriado | franco_trabajado
            $table->string('tipo_dia', 20)->default('laboral');
            // franja: diurna | nocturna | cualquiera
            $table->string('franja', 20)->default('cualquiera');
            // base_calculo: diaria | semanal
            $table->string('base_calculo', 10)->default('diaria');
            // A partir de cuántas horas aplica el recargo (0 = desde la primera hora)
            $table->decimal('horas_umbral', 5, 2)->default(8.00);
            // Porcentaje de recargo (50 = 50%, 100 = 100%)
            $table->decimal('porcentaje_recargo', 5, 2)->default(50.00);
            // JSON: estados de fichada que activan esta regla (null = todos)
            $table->text('estados_fichada')->nullable();
            // Orden de aplicación de reglas (menor número = se aplica primero)
            $table->smallInteger('orden')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['convenio_id', 'activo', 'tipo_dia', 'orden']);
        });

        // ── CONVENIO EN EMPLEADOS ──────────────────────────────────────
        Schema::table('empleados', function (Blueprint $table) {
            $table->unsignedBigInteger('convenio_id')->nullable()->after('turnoId');
            $table->foreign('convenio_id')
                  ->references('id')->on('convenios')
                  ->nullOnDelete();
        });

        // ── CONVENIO EN OBJETIVOS ──────────────────────────────────────
        Schema::table('objetivos', function (Blueprint $table) {
            $table->unsignedBigInteger('convenio_id')->nullable()->after('id');
            $table->foreign('convenio_id')
                  ->references('id')->on('convenios')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('objetivos', function (Blueprint $table) {
            $table->dropForeign(['convenio_id']);
            $table->dropColumn('convenio_id');
        });
        Schema::table('empleados', function (Blueprint $table) {
            $table->dropForeign(['convenio_id']);
            $table->dropColumn('convenio_id');
        });
        Schema::dropIfExists('reglas_horas_extras');
        Schema::dropIfExists('convenios');
    }
};
