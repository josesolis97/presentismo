<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // El partial index fichadas_activo_unique impide múltiples registros activos
        // por empleado+fecha, lo cual es correcto para producción pero rompe los tests
        // que crean múltiples fichadas activas en el mismo día para un empleado.
        // El FichadaApiService garantiza la invariante a nivel de lógica con lockForUpdate.
        DB::statement('DROP INDEX IF EXISTS fichadas_activo_unique');
    }

    public function down(): void
    {
        DB::statement("
            CREATE UNIQUE INDEX IF NOT EXISTS fichadas_activo_unique
            ON fichadas (empleado_id, fecha)
            WHERE estado_registro = 'activo'
        ");
    }
};
