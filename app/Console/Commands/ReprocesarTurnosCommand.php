<?php

namespace App\Console\Commands;

use App\Models\CierreMensual;
use App\Models\Fichada;
use App\Models\ProgramacionTurno;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReprocesarTurnosCommand extends Command
{
    protected $signature = 'turnos:reprocesar
                            {--desde=    : Fecha de inicio (Y-m-d). Por defecto: primera fecha con programaciones pendientes}
                            {--hasta=    : Fecha de fin (Y-m-d). Por defecto: ayer}
                            {--dry-run   : Muestra qué se procesaría sin crear fichadas}';

    protected $description = 'Reprocesa todos los turnos programados pasados que no fueron aplicados.';

    public function handle(): int
    {
        $dryRun  = (bool) $this->option('dry-run');
        $hastaStr = $this->option('hasta') ?? now()->subDay()->toDateString();

        try {
            $hasta = Carbon::parse($hastaStr);
        } catch (\Throwable) {
            $this->error("Fecha inválida en --hasta: {$hastaStr}");
            return self::FAILURE;
        }

        $query = ProgramacionTurno::with(['empleado', 'turno'])
            ->where('estado', 'programado')
            ->where('fecha', '<=', $hasta->toDateString())
            ->orderBy('fecha');

        if ($desdeStr = $this->option('desde')) {
            try {
                $desde = Carbon::parse($desdeStr);
            } catch (\Throwable) {
                $this->error("Fecha inválida en --desde: {$desdeStr}");
                return self::FAILURE;
            }
            $query->where('fecha', '>=', $desde->toDateString());
        }

        $programaciones = $query->get();

        if ($programaciones->isEmpty()) {
            $this->info('No hay turnos pendientes en el rango especificado.');
            return self::SUCCESS;
        }

        $fechas = $programaciones->pluck('fecha')->map->toDateString()->unique()->sort()->values();

        $this->info(
            ($dryRun ? '[DRY-RUN] ' : '') .
            "Reprocesando {$programaciones->count()} turno(s) en {$fechas->count()} fecha(s)."
        );

        $totalCreadas  = 0;
        $totalOmitidas = 0;

        foreach ($fechas as $fechaStr) {
            $this->line("\n--- {$fechaStr} ---");

            $del_dia = $programaciones->filter(
                fn ($p) => $p->fecha->toDateString() === $fechaStr
            );

            foreach ($del_dia as $prog) {
                $label = "{$prog->empleado->apellido}, {$prog->empleado->nombre}";

                // Franco: marcar como aplicado sin crear fichada
                if ($prog->turno?->tipo_turno === 'franco') {
                    if ($dryRun) {
                        $this->line("  [DRY] Franco: {$label} — día libre, sin fichada.");
                    } else {
                        $prog->update(['estado' => 'aplicado']);
                        $this->line("  Franco: {$label} — día libre, sin fichada.");
                    }
                    $totalCreadas++;
                    continue;
                }

                if (CierreMensual::esCerrado($fechaStr)) {
                    $this->warn("  Omitido (mes cerrado): {$label}");
                    $totalOmitidas++;
                    continue;
                }

                $existente = Fichada::where('empleado_id', $prog->empleado_id)
                    ->where('fecha', $fechaStr)
                    ->where('estado_registro', 'activo')
                    ->exists();

                if ($existente) {
                    $this->warn("  Omitido (fichada ya existe): {$label}");
                    $totalOmitidas++;
                    continue;
                }

                if ($dryRun) {
                    $this->line("  [DRY] Crearía fichada: {$label} → {$prog->turno->nombre}");
                    $totalCreadas++;
                    continue;
                }

                try {
                    DB::transaction(function () use ($prog, $fechaStr) {
                        Fichada::create([
                            'empleado_id'     => $prog->empleado_id,
                            'fecha'           => $fechaStr,
                            'hora_entrada'    => $prog->turno->hora_entrada,
                            'hora_salida'     => $prog->turno->hora_salida,
                            'estado'          => 'normal',
                            'estado_registro' => 'activo',
                            'justificado'     => false,
                            'observacion'     => 'Reprocesado: ' . now()->format('d/m/Y H:i'),
                        ]);

                        $prog->update(['estado' => 'aplicado']);
                    });

                    $this->line("  ✓ {$label} → {$prog->turno->nombre}");
                    $totalCreadas++;
                } catch (\Throwable $e) {
                    Log::error('Error reprocesando turno', [
                        'empleado_id' => $prog->empleado_id,
                        'fecha'       => $fechaStr,
                        'error'       => $e->getMessage(),
                    ]);
                    $this->error("  ✗ Error con {$label}: {$e->getMessage()}");
                    $totalOmitidas++;
                }
            }
        }

        $this->newLine();
        $this->info(
            ($dryRun ? '[DRY-RUN] ' : '') .
            "Resultado: {$totalCreadas} fichadas " . ($dryRun ? 'a crear' : 'creadas') .
            ", {$totalOmitidas} omitidas."
        );

        return self::SUCCESS;
    }
}
