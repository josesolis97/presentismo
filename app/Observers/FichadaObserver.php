<?php

namespace App\Observers;

use App\Models\Fichada;
use App\Models\LogFichada;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class FichadaObserver
{
    /**
     * Registra la creación de una fichada nueva (acción = 'creacion').
     * Las correcciones se registran desde CorregirFichadaAction directamente.
     */
    public function created(Fichada $fichada): void
    {
        // Solo logueamos creaciones de registros activos (no las correcciones internas)
        if ($fichada->estado_registro !== 'activo') {
            return;
        }

        LogFichada::create([
            'fichada_id'       => $fichada->id,
            'empleado_id'      => $fichada->empleado_id,
            'accion'           => 'creacion',
            'campo_modificado' => null,
            'valor_anterior'   => null,
            'valor_nuevo'      => json_encode($this->snapshot($fichada)),
            'user_id'          => Auth::guard('web')->id(),
            'motivo'           => 'Registro inicial',
            'ip_address'       => Request::ip(),
            'created_at'       => now(),
        ]);
    }

    /** Datos relevantes de la fichada para el snapshot */
    private function snapshot(Fichada $fichada): array
    {
        return [
            'fecha'            => $fichada->fecha?->toDateString(),
            'hora_entrada'     => $fichada->hora_entrada,
            'hora_salida'      => $fichada->hora_salida,
            'estado'           => $fichada->estado instanceof \BackedEnum
                                    ? $fichada->estado->value
                                    : $fichada->estado,
            'minutos_tardanza' => $fichada->minutos_tardanza,
            'justificado'      => $fichada->justificado,
            'observacion'      => $fichada->observacion,
        ];
    }
}
