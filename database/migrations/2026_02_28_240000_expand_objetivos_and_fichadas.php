<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── OBJETIVOS: agregar campos completos ──────────────────────
        Schema::table('objetivos', function (Blueprint $table) {
            $table->text('codigoObjetivo')->nullable()->after('id');
            $table->text('codigoH')->nullable()->after('codigoObjetivo');
            $table->text('empresa')->nullable()->after('nombre');
            $table->text('direccion')->nullable();
            $table->text('entreCalles')->nullable();
            $table->text('barrio')->nullable();
            $table->text('partido')->nullable();
            $table->text('localidad')->nullable();
            $table->text('provincia')->nullable();
            $table->text('codigoPostal')->nullable();
            $table->text('telefonos')->nullable();   // varios teléfonos, texto libre
            $table->text('seccion')->nullable();
            $table->text('zonaDGI')->nullable();
            $table->date('fechaInicio')->nullable();
            $table->date('fechaFin')->nullable();
            $table->text('observaciones')->nullable();
        });

        // ── FICHADAS: actualizar default de estado ────────────────────
        DB::statement('ALTER TABLE "fichadas" ALTER COLUMN "estado" SET DEFAULT \'normal\'');
    }

    public function down(): void
    {
        Schema::table('objetivos', function (Blueprint $table) {
            $table->dropColumn([
                'codigoObjetivo', 'codigoH', 'empresa', 'direccion',
                'entreCalles', 'barrio', 'partido', 'localidad',
                'provincia', 'codigoPostal', 'telefonos', 'seccion',
                'zonaDGI', 'fechaInicio', 'fechaFin', 'observaciones',
            ]);
        });

        DB::statement('ALTER TABLE "fichadas" ALTER COLUMN "estado" SET DEFAULT \'presente\'');
    }
};
