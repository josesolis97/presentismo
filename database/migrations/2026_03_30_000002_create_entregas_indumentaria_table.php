<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entregas_indumentaria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indumentaria_id')->constrained('indumentarias')->cascadeOnDelete();
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
            $table->foreignId('entregado_por')->constrained('users');
            $table->unsignedInteger('cantidad')->default(1);
            $table->date('fecha_entrega');
            $table->boolean('con_devolucion')->default(false);
            $table->date('fecha_devolucion_esperada')->nullable();
            $table->string('estado')->default('definitivo'); // EstadoEntregaIndumentaria enum
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entregas_indumentaria');
    }
};
