<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fichadas', function (Blueprint $table) {
            $table->id();
            // Referencia a empleados (sin FK constraint para compatibilidad con DB existente)
            $table->unsignedBigInteger('empleado_id');
            $table->date('fecha');
            $table->time('hora_entrada')->nullable();
            $table->time('hora_salida')->nullable();
            $table->string('estado')->default('presente'); // EstadoFichada enum
            $table->integer('minutos_tardanza')->default(0);
            $table->boolean('justificado')->default(false);
            $table->text('observacion')->nullable();
            $table->timestamps();

            $table->unique(['empleado_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fichadas');
    }
};
