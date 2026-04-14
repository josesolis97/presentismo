<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->string('tipo_turno', 20)->nullable()->after('hora_salida');
            $table->string('color', 7)->nullable()->after('tipo_turno');
            $table->string('abreviatura', 10)->nullable()->after('color');
        });
    }

    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table) {
            $table->dropColumn(['tipo_turno', 'color', 'abreviatura']);
        });
    }
};
