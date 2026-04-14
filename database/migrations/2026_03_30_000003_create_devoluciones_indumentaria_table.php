<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devoluciones_indumentaria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entrega_id')->constrained('entregas_indumentaria')->cascadeOnDelete();
            $table->foreignId('recibido_por')->constrained('users');
            $table->unsignedInteger('cantidad')->default(1);
            $table->date('fecha_devolucion');
            $table->text('observaciones')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devoluciones_indumentaria');
    }
};
