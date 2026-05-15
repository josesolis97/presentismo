<?php

namespace App\Console\Commands;

use App\Models\CierreMensual;
use App\Models\Fichada;
use App\Models\ProgramacionTurno;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AplicarTurnosCommand extends Command
{
    protected $signature = 'turnos:aplicar
                            {--fecha= : Fecha a procesar (Y-m-d). Por defecto: hoy}
                            {--auto   : Modo automático: sólo aplica turnos cuya hora de entrada ya llegó}';

    protected $description = 'Crea fichadas automáticamente a partir de los turnos programados para la fecha dada.';

    public function handle(): int
    {
        $fechaStr  = $this->option('fecha') ?? now()->toDateString();
        $modoAuto  = (bool) $this->option('auto');

        try {
            $fecha = Carbon::parse($fechaStr);
        } catch (\Throwable) {
            $this->error("Fecha inválida: {$fechaStr}. Use formato Y-m-d.");
            return self::FAILURE;
        }

        if ($modoAuto) {
            $this->line("[Auto] Procesando turnos iniciados para: {$fecha->toDateString()} (hora actual: " . now()->format('H:i') . ")");
        } else {
            $this->info("Procesando todos los turnos para: {$fecha->toDateString()}");
        }

        $programaciones = ProgramacionTurno::with(['empleado', 'turno'])
            ->where('fecha', $fecha->toDateString())
            ->where('estado', 'programado')
            ->get();

        // En modo --auto: filtrar turnos cuya hora_entrada ya pasó (franco siempre pasa)
        if ($modoAuto) {
            $horaActual     = now()->format('H:i:s');
            $programaciones = $programaciones->filter(function ($prog) use ($horaActual) {
                if ($prog->turno?->tipo_turno === 'franco') return true;
                return $prog->turno && $prog->turno->hora_entrada <= $horaActual;
            });
        }

        if ($programaciones->isEmpty()) {
            $this->line('No hay turnos ' . ($modoAuto ? 'iniciados ' : '') . 'pendientes para esta fecha.');
            return self::SUCCESS;
        }

        $creadas  = 0;
        $omitidas = 0;

        foreach ($programaciones as $prog) {
            // Franco: marcar como aplicado sin crear fichada
            if ($prog->turno?->tipo_turno === 'franco') {
                $prog->update(['estado' => 'aplicado']);
                $this->line("  Franco: {$prog->empleado->apellido}, {$prog->empleado->nombre} — día libre, sin fichada.");
                continue;
            }

            // Verificar si el mes está cerrado
            if (CierreMensual::esCerrado($prog->fecha)) {
                $this->warn("  Omitido (mes cerrado): {$prog->empleado->apellido}, {$prog->empleado->nombre} — {$prog->fecha->format('d/m/Y')}");
                $omitidas++;
                continue;
            }

            // Verificar si ya existe fichada activa para ese empleado+fecha
            $existente = Fichada::where('empleado_id', $prog->empleado_id)
                ->where('fecha', $fecha->toDateString())
                ->where('estado_registro', 'activo')
                ->first();

            if ($existente) {
                $this->warn("  Omitido: {$prog->empleado->apellido}, {$prog->empleado->nombre} — ya tiene fichada activa.");
                $omitidas++;
                continue;
            }

            $observacion = $modoAuto
                ? 'Auto: ' . now()->format('d/m H:i')
                : null;

            try {
                DB::transaction(function () use ($prog, $fecha, $observacion) {
                    Fichada::create([
                        'empleado_id'     => $prog->empleado_id,
                        'fecha'           => $fecha->toDateString(),
                        'hora_entrada'    => $prog->turno->hora_entrada,
                        'hora_salida'     => $prog->turno->hora_salida,
                        'estado'          => 'normal',
                        'estado_registro' => 'activo',
                        'justificado'     => false,
                        'observacion'     => $observacion,
                    ]);

                    $prog->update(['estado' => 'aplicado']);
                });

                $this->line("  ✓ {$prog->empleado->apellido}, {$prog->empleado->nombre} → {$prog->turno->nombre}" . ($modoAuto ? " [{$prog->turno->hora_entrada}]" : ''));
                $creadas++;
            } catch (\Throwable $e) {
                Log::error('Error procesando turno', [
                    'empleado_id' => $prog->empleado_id,
                    'fecha'       => $fecha->toDateString(),
                    'error'       => $e->getMessage(),
                ]);
                $this->error("  ✗ Error con {$prog->empleado->apellido}, {$prog->empleado->nombre}: {$e->getMessage()}");
                $omitidas++;
            }
        }

        $this->newLine();
        $this->info("Resultado: {$creadas} fichadas creadas, {$omitidas} omitidas (ya existían).");

        return self::SUCCESS;
    }
}
