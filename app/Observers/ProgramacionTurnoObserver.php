<?php

namespace App\Observers;

use App\Models\Fichada;
use App\Models\ProgramacionTurno;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ProgramacionTurnoObserver
{
    public function deleted(ProgramacionTurno $programacion): void
    {
        $fechaStr = $programacion->fecha instanceof Carbon
            ? $programacion->fecha->toDateString()
            : substr((string) $programacion->fecha, 0, 10);

        $desactivadas = Fichada::where('empleado_id', $programacion->empleado_id)
            ->where('fecha', $fechaStr)
            ->where('estado_registro', 'activo')
            ->get();

        foreach ($desactivadas as $fichada) {
            $fichada->update(['estado_registro' => 'inactivo']);

            Log::info('Fichada desactivada por borrado de programación', [
                'fichada_id'      => $fichada->id,
                'empleado_id'     => $fichada->empleado_id,
                'fecha'           => $fechaStr,
                'programacion_id' => $programacion->id,
            ]);
        }
    }
}
