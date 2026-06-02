<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('turnos')->where('tipo_turno', 'franco')->exists()) {
            DB::table('turnos')->insert([
                'nombre'       => 'FRANCO',
                'tipo_turno'   => 'franco',
                'abreviatura'  => 'FC',
                'hora_entrada' => null,
                'hora_salida'  => null,
                'color'        => '#7c3aed',
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('turnos')->where('tipo_turno', 'franco')->delete();
    }
};
