<?php

namespace App\Console\Commands;

use App\Models\Ausencia;
use App\Models\Fichada;
use App\Models\ProgramacionTurno;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AplicarProgramacionesPendientesCommand extends Command
{
    protected $signature = 'programaciones:aplicar
                            {--dry-run : Muestra cuántas se procesarían sin modificar datos}
                            {--hasta= : Fecha límite inclusive (Y-m-d). Por defecto: hoy}';

    protected $description = 'Aplica todas las programaciones pendientes creando sus fichadas.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $hasta  = $this->option('hasta')
            ? Carbon::parse($this->option('hasta'))->endOfDay()
            : Carbon::now()->endOfDay();

        $this->line("Aplicando hasta: " . $hasta->toDateString());

        // Programaciones con turno que tenga horas (no FRANCO):
        // - estado 'programado' (nunca procesadas)
        // - estado 'aplicado' pero sin fichada activa (huérfanas)
        $conHoras = ProgramacionTurno::with('turno')
            ->where('fecha', '<=', $hasta)
            ->where(fn ($q) => $q
                ->whereHas('turno', fn ($q2) => $q2->whereNotNull('hora_entrada')->whereNotNull('hora_salida'))
                ->orWhere(fn ($q2) => $q2->whereNotNull('hora_entrada_custom')->whereNotNull('hora_salida_custom'))
            );

        $programadas = (clone $conHoras)->where('estado', 'programado')->get();

        $huerfanas = (clone $conHoras)
            ->where('estado', 'aplicado')
            ->whereNotExists(function ($q) {
                $q->from('fichadas')
                    ->whereColumn('fichadas.empleado_id', 'programacion_turnos.empleado_id')
                    ->whereColumn('fichadas.fecha', 'programacion_turnos.fecha')
                    ->where('fichadas.estado_registro', 'activo')
                    ->whereRaw('fichadas.hora_entrada = COALESCE(programacion_turnos.hora_entrada_custom, (SELECT hora_entrada FROM turnos WHERE id = programacion_turnos.turno_id))');
            })
            ->get();

        $pendientes = $programadas->merge($huerfanas)->sortBy('fecha')->values();

        if ($huerfanas->count() > 0) {
            $this->line("  → {$programadas->count()} programadas + {$huerfanas->count()} aplicadas sin fichada (huérfanas)");
        }

        if ($pendientes->isEmpty()) {
            $this->info('No hay programaciones pendientes con turno asignado.');
            return self::SUCCESS;
        }

        $this->info("Programaciones a procesar: {$pendientes->count()}");

        // Pre-cargar ausencias aprobadas por empleado
        $empIds    = $pendientes->pluck('empleado_id')->unique()->values();
        $fechaMin  = $pendientes->min('fecha');
        $fechaMax  = $pendientes->max('fecha');

        $ausenciasPorEmp = Ausencia::where('estado', 'aprobado')
            ->where('fecha_fin',    '>=', $fechaMin)
            ->where('fecha_inicio', '<=', $fechaMax)
            ->whereIn('empleado_id', $empIds)
            ->get()
            ->groupBy('empleado_id')
            ->map(function ($ausencias) {
                $dias = [];
                foreach ($ausencias as $aus) {
                    $cur = Carbon::parse($aus->fecha_inicio);
                    $fin = Carbon::parse($aus->fecha_fin);
                    while ($cur->lte($fin)) {
                        $dias[$cur->toDateString()] = true;
                        $cur->addDay();
                    }
                }
                return $dias;
            });

        // Pre-cargar fichadas activas existentes por empleado+fecha+hora_entrada
        // Key includes hora_entrada so each shift is matched against its own fichada
        $fichadasExistentes = Fichada::where('estado_registro', 'activo')
            ->where('fecha', '>=', $fechaMin)
            ->where('fecha', '<=', $fechaMax)
            ->whereIn('empleado_id', $empIds)
            ->get()
            ->groupBy(fn ($f) => $f->empleado_id . '_' . (
                $f->fecha instanceof Carbon
                    ? $f->fecha->toDateString()
                    : substr((string) $f->fecha, 0, 10)
            ) . '_' . substr((string) $f->hora_entrada, 0, 5))
            ->map(fn ($g) => true);

        $creadas  = 0;
        $omitidas = 0;
        $errores  = 0;

        $bar = $this->output->createProgressBar($pendientes->count());
        $bar->start();

        foreach ($pendientes as $prog) {
            $bar->advance();

            $fechaStr = $prog->fecha instanceof Carbon
                ? $prog->fecha->toDateString()
                : substr((string) $prog->fecha, 0, 10);

            // Saltar si tiene ausencia aprobada ese día
            if (isset($ausenciasPorEmp[$prog->empleado_id][$fechaStr])) {
                $omitidas++;
                continue;
            }

            $horaEntrada = $prog->hora_entrada_custom ?? $prog->turno->hora_entrada;
            $horaSalida  = $prog->hora_salida_custom  ?? $prog->turno->hora_salida;

            // Si ya tiene fichada para este turno específico → marcar como aplicado y continuar
            $fichadaKey = $prog->empleado_id . '_' . $fechaStr . '_' . substr((string) $horaEntrada, 0, 5);
            if (isset($fichadasExistentes[$fichadaKey])) {
                if (! $dryRun && $prog->estado === 'programado') {
                    $prog->update(['estado' => 'aplicado']);
                }
                $omitidas++;
                continue;
            }

            // Guard: never create a fichada for a turno without hours (FRANCO or misconfigured)
            if (! $horaEntrada || ! $horaSalida) {
                if (! $dryRun) $prog->update(['estado' => 'aplicado']);
                $omitidas++;
                continue;
            }

            if ($dryRun) {
                $creadas++;
                continue;
            }

            try {
                DB::transaction(function () use ($prog, $fechaStr) {
                    Fichada::create([
                        'empleado_id'     => $prog->empleado_id,
                        'fecha'           => $fechaStr,
                        'hora_entrada'    => $horaEntrada,
                        'hora_salida'     => $horaSalida,
                        'estado'          => 'normal',
                        'estado_registro' => 'activo',
                        'justificado'     => false,
                        'observacion'     => $prog->observacion
                            ? $prog->observacion . ' [auto ' . now()->format('d/m/Y H:i') . ']'
                            : 'Aplicado automáticamente: ' . now()->format('d/m/Y H:i'),
                    ]);

                    if ($prog->estado !== 'aplicado') {
                        $prog->update(['estado' => 'aplicado']);
                    }
                });

                $creadas++;
            } catch (\Throwable $e) {
                $errores++;
                Log::error('AplicarProgramaciones error', [
                    'prog_id'     => $prog->id,
                    'empleado_id' => $prog->empleado_id,
                    'fecha'       => $fechaStr,
                    'error'       => $e->getMessage(),
                ]);
            }
        }

        $bar->finish();
        $this->newLine(2);

        $accion = $dryRun ? 'se crearían' : 'creadas';
        $this->info("Fichadas {$accion}: {$creadas}");
        $this->line("Omitidas (ya tienen fichada o ausencia): {$omitidas}");

        if ($errores > 0) {
            $this->warn("Errores: {$errores} (revisar log)");
        }

        return self::SUCCESS;
    }
}
