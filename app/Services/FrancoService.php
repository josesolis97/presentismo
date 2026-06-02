<?php

namespace App\Services;

use App\Models\Ausencia;
use App\Models\ProgramacionTurno;
use App\Models\Turno;
use Carbon\Carbon;

class FrancoService
{
    /**
     * Fills remaining days in a month with franco programaciones for the given employees.
     * Skips days that already have a programacion (any state except cancelled) or an active absence.
     * Must be called after the caller's own programaciones are already persisted (same transaction is fine).
     *
     * @param  int[]    $empIds     Employee IDs to process
     * @param  Carbon   $mesInicio  Any date in the target month — normalised to startOfMonth internally
     * @param  int|null $userId
     * @return int      Number of franco programaciones created
     */
    public static function rellenarMes(array $empIds, Carbon $mesInicio, ?int $userId = null): int
    {
        if (empty($empIds)) return 0;

        $turnoFranco = Turno::where('tipo_turno', 'franco')->first();
        if (! $turnoFranco) return 0;

        $inicio = $mesInicio->copy()->startOfMonth();
        $fin    = $inicio->copy()->endOfMonth();

        $diasMes = [];
        for ($d = $inicio->copy(); $d->lte($fin); $d->addDay()) {
            $diasMes[] = $d->toDateString();
        }

        $progPorEmpleado = ProgramacionTurno::whereIn('empleado_id', $empIds)
            ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
            ->where('estado', '!=', 'cancelado')
            ->get(['empleado_id', 'fecha'])
            ->groupBy('empleado_id')
            ->map(fn ($progs) => $progs
                ->pluck('fecha')
                ->map(fn ($f) => $f instanceof Carbon ? $f->toDateString() : substr((string) $f, 0, 10))
                ->toArray()
            );

        $ausenciasPorEmpleado = Ausencia::whereIn('empleado_id', $empIds)
            ->where('fecha_inicio', '<=', $fin->toDateString())
            ->where('fecha_fin',    '>=', $inicio->toDateString())
            ->where('estado', '!=', 'rechazado')
            ->get(['empleado_id', 'fecha_inicio', 'fecha_fin'])
            ->groupBy('empleado_id')
            ->map(function ($ausencias) {
                $dias = [];
                foreach ($ausencias as $aus) {
                    $cursor = Carbon::parse($aus->fecha_inicio);
                    $finAus = Carbon::parse($aus->fecha_fin);
                    while ($cursor->lte($finAus)) {
                        $dias[] = $cursor->toDateString();
                        $cursor->addDay();
                    }
                }
                return array_unique($dias);
            });

        $insertar = [];
        $now      = now();
        $hoy      = $now->toDateString();

        foreach ($empIds as $empId) {
            $diasConProg = $progPorEmpleado->get($empId, []);
            $diasConAus  = $ausenciasPorEmpleado->get($empId, []);
            $diasLibres  = array_diff($diasMes, $diasConProg, $diasConAus);

            foreach ($diasLibres as $fecha) {
                $insertar[] = [
                    'empleado_id' => $empId,
                    'turno_id'    => $turnoFranco->id,
                    'objetivo_id' => null,
                    'fecha'       => $fecha,
                    'estado'      => $fecha < $hoy ? 'aplicado' : 'programado',
                    'user_id'     => $userId,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }
        }

        if (empty($insertar)) return 0;

        foreach (array_chunk($insertar, 500) as $chunk) {
            ProgramacionTurno::insert($chunk);
        }

        return count($insertar);
    }
}
