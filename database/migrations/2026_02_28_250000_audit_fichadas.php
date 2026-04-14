<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── FICHADAS: agregar columnas de auditoría ────────────────────
        Schema::table('fichadas', function (Blueprint $table) {
            $table->string('estado_registro', 20)->default('activo')->after('observacion');
            $table->unsignedBigInteger('fichada_padre_id')->nullable()->after('estado_registro');
            $table->text('motivo_correccion')->nullable()->after('fichada_padre_id');

            $table->foreign('fichada_padre_id')
                  ->references('id')->on('fichadas')
                  ->nullOnDelete();
        });

        // Reemplazar unique constraint por partial index (solo registros activos)
        DB::statement('ALTER TABLE fichadas DROP CONSTRAINT IF EXISTS fichadas_empleado_id_fecha_unique');
        DB::statement('
            CREATE UNIQUE INDEX fichadas_activo_unique
            ON fichadas (empleado_id, fecha)
            WHERE estado_registro = \'activo\'
        ');

        // ── LOGS_FICHAJES ──────────────────────────────────────────────
        Schema::create('logs_fichajes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fichada_id');
            $table->unsignedBigInteger('empleado_id');   // desnormalizado para queries legales
            $table->string('accion', 20);                // creacion | correccion | anulacion
            $table->string('campo_modificado', 100)->nullable();
            $table->text('valor_anterior')->nullable();
            $table->text('valor_nuevo')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('motivo');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('fichada_id')->references('id')->on('fichadas')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();

            $table->index(['empleado_id', 'created_at']);
            $table->index(['fichada_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logs_fichajes');

        DB::statement('DROP INDEX IF EXISTS fichadas_activo_unique');
        Schema::table('fichadas', function (Blueprint $table) {
            $table->unique(['empleado_id', 'fecha']);
            $table->dropColumn(['estado_registro', 'fichada_padre_id', 'motivo_correccion']);
        });
    }
};
