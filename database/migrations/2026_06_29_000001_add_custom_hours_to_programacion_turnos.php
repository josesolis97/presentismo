<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programacion_turnos', function (Blueprint $table) {
            $table->time('hora_entrada_custom')->nullable()->after('observacion');
            $table->time('hora_salida_custom')->nullable()->after('hora_entrada_custom');
        });
    }

    public function down(): void
    {
        Schema::table('programacion_turnos', function (Blueprint $table) {
            $table->dropColumn(['hora_entrada_custom', 'hora_salida_custom']);
        });
    }
};
