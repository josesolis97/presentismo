<?php

namespace App\Services;

use App\Exceptions\AlreadyCheckedInOutException;
use App\Models\Empleado;
use App\Models\Fichada;
use App\Models\ProgramacionTurno;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FichadaApiService
{
    public function registrarFichada(Empleado $empleado, int $objetivoId): array
    {
        // 1. Buscar programación de turno activa para hoy
        $programacion = ProgramacionTurno::where('empleado_id', $empleado->id)
            ->whereDate('fecha', Carbon::today())
            ->where('estado', '!=', 'cancelado')
            ->with('turno')
            ->first();

        // 2. Calcular observación si el objetivo difiere del programado
        $observacion = null;
        if ($programacion !== null && $programacion->objetivo_id !== $objetivoId) {
            $observacion = "Fichó en objetivo #{$objetivoId}, programado en #{$programacion->objetivo_id}";
        }

        // 3. Dentro de transacción con lock optimista
        return DB::transaction(function () use ($empleado, $objetivoId, $programacion, $observacion) {
            $fichada = Fichada::where('empleado_id', $empleado->id)
                ->whereDate('fecha', Carbon::today())
                ->where('estado_registro', 'activo')
                ->lockForUpdate()
                ->first();

            if ($fichada === null) {
                // Primera fichada del día → registrar entrada
                $minutosTardanza = 0;

                if ($programacion !== null && $programacion->turno !== null && $programacion->turno->hora_entrada !== null) {
                    $horaEntradaTurno = Carbon::parse(
                        Carbon::today()->toDateString() . ' ' . $programacion->turno->hora_entrada
                    );
                    $ahora   = Carbon::now();
                    $minutos = $ahora->diffInMinutes($horaEntradaTurno, false);
                    $minutosTardanza = $minutos < 0 ? (int) abs($minutos) : 0;
                }

                $fichada = Fichada::create([
                    'empleado_id'     => $empleado->id,
                    'fecha'           => Carbon::today(),
                    'hora_entrada'    => Carbon::now()->format('H:i:s'),
                    'hora_salida'     => null,
                    'estado'          => 'normal',
                    'minutos_tardanza' => $minutosTardanza,
                    'estado_registro' => 'activo',
                    'observacion'     => $observacion,
                ]);

                return ['tipo' => 'entrada', 'fichada' => $fichada];
            }

            if ($fichada->hora_salida === null) {
                // Segunda fichada → registrar salida
                $fichada->update(['hora_salida' => Carbon::now()->format('H:i:s')]);

                return ['tipo' => 'salida', 'fichada' => $fichada->fresh()];
            }

            // Ya tiene entrada y salida → excepción
            throw new AlreadyCheckedInOutException();
        });
    }
}
