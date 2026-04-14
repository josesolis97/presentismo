<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feriados', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->unique();
            $table->string('nombre', 255);
            // nacional_inamovible | nacional_trasladable | no_laborable | puente | turistico | provincial
            $table->string('tipo', 30)->default('nacional_inamovible');
            $table->boolean('es_trasladable')->default(false);
            $table->date('fecha_original')->nullable();   // fecha canónica si fue trasladado
            $table->string('ley_decreto', 100)->nullable();
            $table->boolean('aplica_pago_extra')->default(true);
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['fecha', 'activo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feriados');
    }
};
