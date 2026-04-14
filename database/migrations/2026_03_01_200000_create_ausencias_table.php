<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ausencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
            $table->string('tipo', 50);            // 'vacaciones','licencia_medica','art','licencia_con_goce',
                                                   // 'licencia_sin_goce','ausencia_justificada',
                                                   // 'ausencia_injustificada','permiso','duelo','maternidad','otro'
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->integer('dias')->nullable();    // días corridos (calculado o manual)
            $table->text('motivo')->nullable();
            $table->text('observaciones')->nullable();
            $table->string('estado', 20)->default('pendiente'); // pendiente|aprobado|rechazado
            $table->json('archivos')->nullable();   // array de rutas en disco public
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ausencias');
    }
};
