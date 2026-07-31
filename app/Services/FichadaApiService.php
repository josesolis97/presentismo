<?php

namespace App\Services;

use App\Exceptions\AlreadyCheckedInOutException;
use App\Models\Empleado;
use App\Models\Fichada;
use App\Models\ProgramacionTurno;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FichadaApiService
{
    public function registrarFichada(Empleado $empleado, int $objetivoId): array
    {
        // All non-cancelled, timed shifts for today
        $programaciones = ProgramacionTurno::where('empleado_id', $empleado->id)
            ->whereDate('fecha', Carbon::today())
            ->where('estado', '!=', 'cancelado')
            ->with('turno')
            ->get()
            ->filter(fn ($p) => $p->turno?->hora_entrada && $p->turno?->hora_salida)
            ->values();

        return DB::transaction(function () use ($empleado, $objetivoId, $programaciones) {
            // If there is an open fichada (entrada but no salida) → clock out
            $abierta = Fichada::where('empleado_id', $empleado->id)
                ->whereDate('fecha', Carbon::today())
                ->whereNull('hora_salida')
                ->where('estado_registro', 'activo')
                ->lockForUpdate()
                ->first();

            if ($abierta !== null) {
                $abierta->update(['hora_salida' => Carbon::now()->format('H:i:s')]);
                return ['tipo' => 'salida', 'fichada' => $abierta->fresh()];
            }

            // Find which shift to clock into next
            $fichadasHoy = Fichada::where('empleado_id', $empleado->id)
                ->whereDate('fecha', Carbon::today())
                ->where('estado_registro', 'activo')
                ->get();

            $programacion = $this->findNextShift($programaciones, $fichadasHoy);

            // No unclocked shifts remain
            if ($programacion === null && $fichadasHoy->isNotEmpty()) {
                throw new AlreadyCheckedInOutException();
            }

            // Calculate tardanza and objective mismatch note
            $minutosTardanza = 0;
            $observacion     = null;

            if ($programacion !== null) {
                $horaEntradaTurno = Carbon::parse(
                    Carbon::today()->toDateString() . ' ' . $programacion->turno->hora_entrada
                );
                $diff = Carbon::now()->diffInMinutes($horaEntradaTurno, false);
                $minutosTardanza = $diff < 0 ? (int) abs($diff) : 0;

                if ($programacion->objetivo_id !== $objetivoId) {
                    $observacion = "Fichó en objetivo #{$objetivoId}, programado en #{$programacion->objetivo_id}";
                }
            }

            $fichada = Fichada::create([
                'empleado_id'      => $empleado->id,
                'fecha'            => Carbon::today(),
                'hora_entrada'     => Carbon::now()->format('H:i:s'),
                'hora_salida'      => null,
                'estado'           => 'normal',
                'minutos_tardanza' => $minutosTardanza,
                'estado_registro'  => 'activo',
                'observacion'      => $observacion,
            ]);

            return ['tipo' => 'entrada', 'fichada' => $fichada];
        });
    }

    /**
     * Finds the next shift the employee should clock into.
     *
     * Each existing fichada is assigned to the shift whose hora_entrada it best
     * matches (smallest directed delta: prefer past starts, penalise future).
     * The returned programacion is the earliest unmatched shift.
     */
    private function findNextShift(Collection $programaciones, Collection $fichadasHoy): ?ProgramacionTurno
    {
        if ($programaciones->isEmpty()) {
            return null;
        }

        // Assign each fichada to its closest shift
        $matchedIds = [];
        foreach ($fichadasHoy as $f) {
            $fichMin = $this->horaToMin(substr((string) $f->hora_entrada, 0, 5));
            $best    = $programaciones
                ->sortBy(fn ($p) => $this->directedDelta($fichMin, $this->horaToMin($p->turno->hora_entrada)))
                ->first();
            if ($best) {
                $matchedIds[] = $best->id;
            }
        }

        $nowMin = Carbon::now()->hour * 60 + Carbon::now()->minute;

        return $programaciones
            ->filter(fn ($p) => ! in_array($p->id, $matchedIds, true))
            ->sortBy(fn ($p) => $this->directedDelta($nowMin, $this->horaToMin($p->turno->hora_entrada)))
            ->first();
    }

    /** Delta dirigido: turnos ya iniciados primero (delta pequeño positivo), futuros al final. */
    private function directedDelta(int $actualMin, int $entradaMin): int
    {
        $delta = $actualMin - $entradaMin;
        return $delta >= 0 ? $delta : (10000 + abs($delta));
    }

    private function horaToMin(string $hora): int
    {
        [$h, $m] = explode(':', $hora . ':00');
        return (int) $h * 60 + (int) $m;
    }
}
