<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── SECTORES ──────────────────────────────────────────────
        Schema::create('sectores', function (Blueprint $table) {
            $table->id();
            $table->text('nombre');
            $table->timestamps();
        });

        // ── CARGOS ────────────────────────────────────────────────
        Schema::create('cargos', function (Blueprint $table) {
            $table->id();
            $table->text('nombre');
            $table->timestamps();
        });

        // ── TURNOS ────────────────────────────────────────────────
        Schema::create('turnos', function (Blueprint $table) {
            $table->id();
            $table->text('nombre');
            $table->time('hora_entrada')->nullable();
            $table->time('hora_salida')->nullable();
            $table->timestamps();
        });

        // ── OBJETIVOS ─────────────────────────────────────────────
        Schema::create('objetivos', function (Blueprint $table) {
            $table->id();
            $table->text('nombre');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('objetivos');
        Schema::dropIfExists('turnos');
        Schema::dropIfExists('cargos');
        Schema::dropIfExists('sectores');
    }
};
