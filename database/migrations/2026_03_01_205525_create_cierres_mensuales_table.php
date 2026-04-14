<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cierres_mensuales', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('anio');
            $table->unsignedTinyInteger('mes'); // 1-12
            $table->string('estado', 20)->default('cerrado'); // cerrado | reabierto
            $table->unsignedBigInteger('cerrado_por_id')->nullable();
            $table->timestamp('cerrado_at')->nullable();
            $table->unsignedBigInteger('reabierto_por_id')->nullable();
            $table->timestamp('reabierto_at')->nullable();
            $table->text('observacion')->nullable();
            $table->json('resumen')->nullable(); // Array de totales por empleado
            $table->timestamps();

            $table->unique(['anio', 'mes']);
            $table->foreign('cerrado_por_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('reabierto_por_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cierres_mensuales');
    }
};
