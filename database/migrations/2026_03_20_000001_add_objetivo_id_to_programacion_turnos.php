<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programacion_turnos', function (Blueprint $table) {
            $table->foreignId('objetivo_id')
                ->nullable()
                ->after('turno_id')
                ->constrained('objetivos')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('programacion_turnos', function (Blueprint $table) {
            $table->dropForeignIdFor(\App\Models\Objetivo::class);
            $table->dropColumn('objetivo_id');
        });
    }
};
