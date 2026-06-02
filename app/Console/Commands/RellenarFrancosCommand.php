<?php

namespace App\Console\Commands;

use App\Models\Empleado;
use App\Models\ProgramacionTurno;
use App\Models\Turno;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RellenarFrancosCommand extends Command
{
    protected $signature = 'turnos:rellenar-francos
                            {--mes= : Mes a procesar (YYYY-MM). Por defecto: mes anterior y mes actual}
                            {--dry-run : Solo muestra cuántos se crearían, sin insertar}';

    protected $description = 'Crea programaciones de franco para los días sin asignación en los meses indicados.';

    public function handle(): int
    {
        $turnoFranco = Turno::where('tipo_turno', 'franco')->first();

        if (! $turnoFranco) {
            $this->error('No existe un turno con tipo_turno = "franco". Abortando.');
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');

        // Determinar meses a procesar
        if ($this->option('mes')) {
            $meses = [Carbon::parse($this->option('mes') . '-01')];
        } else {
            $meses = [
                now()->subMonth()->startOfMonth(),
                now()->startOfMonth(),
            ];
        }

        $empleados = Empleado::where('activo', true)->get();
        $total     = 0;

        foreach ($meses as $inicio) {
            $fin   = $inicio->copy()->endOfMonth();
            $label = $inicio->locale('es')->isoFormat('MMMM YYYY');

            $this->info("\n📅 Procesando: {$label}");

            // Generar todos los días del mes
            $diasMes = [];
            for ($d = $inicio->copy(); $d->lte($fin); $d->addDay()) {
                $diasMes[] = $d->toDateString();
            }

            // Traer todas las programaciones del mes de una sola query
            $progExistentes = ProgramacionTurno::whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
                ->where('estado', '!=', 'cancelado')
                ->get(['empleado_id', 'fecha', 'turno_id'])
                ->groupBy('empleado_id');

            // IDs de empleados con al menos una programación NO franco en el mes
            $empleadosConTurnoReal = $progExistentes
                ->filter(fn ($progs) => $progs->contains(
                    fn ($p) => $p->turno_id !== $turnoFranco->id
                ))
                ->keys()
                ->toArray();

            $progFechasPorEmpleado = $progExistentes->map(fn ($progs) => $progs->pluck('fecha')
                ->map(fn ($f) => $f instanceof Carbon ? $f->toDateString() : substr((string) $f, 0, 10))
                ->toArray()
            );

            // Días con ausencia por empleado en el mes (para no pisarlas con franco)
            $ausenciasPorEmpleado = \App\Models\Ausencia::where('fecha_inicio', '<=', $fin->toDateString())
                ->where('fecha_fin', '>=', $inicio->toDateString())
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

            $creados  = 0;
            $insertar = [];
            $hoy      = now()->toDateString();

            foreach ($empleados as $emp) {
                // Solo empleados con al menos un turno real en el mes
                if (! in_array($emp->id, $empleadosConTurnoReal)) continue;

                $diasConProg   = $progFechasPorEmpleado->get($emp->id, []);
                $diasConAus    = $ausenciasPorEmpleado->get($emp->id, []);
                $diasSinProg   = array_diff($diasMes, $diasConProg, $diasConAus);

                foreach ($diasSinProg as $fecha) {
                    $insertar[] = [
                        'empleado_id' => $emp->id,
                        'turno_id'    => $turnoFranco->id,
                        'objetivo_id' => null,
                        'fecha'       => $fecha,
                        'estado'      => $fecha < $hoy ? 'aplicado' : 'programado',
                        'user_id'     => null,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ];
                    $creados++;
                }
            }

            if ($dryRun) {
                $this->line("  [dry-run] Se crearían {$creados} franco(s).");
            } else {
                try {
                    // Insert en chunks para no sobrecargar la query
                    DB::transaction(function () use ($insertar) {
                        foreach (array_chunk($insertar, 500) as $chunk) {
                            ProgramacionTurno::insert($chunk);
                        }
                    });
                    $this->line("  ✓ {$creados} franco(s) creados.");
                } catch (\Throwable $e) {
                    Log::error('RellenarFrancos error', ['mes' => $label, 'error' => $e->getMessage()]);
                    $this->error("  ✗ Error: {$e->getMessage()}");
                    return self::FAILURE;
                }
            }

            $total += $creados;
        }

        $accion = $dryRun ? 'se crearían' : 'creados';
        $this->newLine();
        $this->info("Total {$accion}: {$total} franco(s).");

        return self::SUCCESS;
    }
}
