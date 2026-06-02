<?php

namespace App\Filament\Pages;

use App\Enums\EstadoFichada;
use App\Models\Ausencia;
use App\Models\CierreMensual;
use App\Models\Fichada;
use App\Services\CalculadorHorasService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class CierreMensualPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-lock-closed';
    protected static string|\UnitEnum|null   $navigationGroup = 'Presentismo';
    protected static ?int                    $navigationSort  = 2;
    protected static ?string                 $title           = 'Cierre Mensual';
    protected string                         $view            = 'filament.pages.cierre-mensual';

    /** Mes seleccionado para ver resumen (formato Y-m) */
    public ?string $mesResumen = null;

    /** Motivo de reapertura */
    public string $motivoReapertura = '';

    public function getMeses(): array
    {
        $cierres = CierreMensual::with('cerradoPor')->get()
            ->keyBy(fn ($c) => "{$c->anio}-{$c->mes}");

        $meses  = [];
        $cursor = Carbon::now()->startOfMonth();

        for ($i = 0; $i < 24; $i++) {
            $key    = $cursor->year . '-' . $cursor->month;
            $cierre = $cierres->get($key);

            $meses[] = [
                'anio'          => $cursor->year,
                'mes'           => $cursor->month,
                'nombre'        => $cursor->locale('es')->isoFormat('MMMM YYYY'),
                'estado'        => $cierre?->estado ?? 'abierto',
                'cerrado_por'   => $cierre?->cerradoPor?->name,
                'cerrado_at'    => $cierre?->cerrado_at
                    ? ucfirst($cierre->cerrado_at->locale('es')->isoFormat('ddd')) . ' ' . $cierre->cerrado_at->format('d/m/Y H:i')
                    : null,
                'tiene_resumen' => $cierre && ! empty($cierre->resumen),
                'cierre_id'     => $cierre?->id,
            ];

            $cursor->subMonth();
        }

        return $meses;
    }

    public function cerrarMes(int $anio, int $mes): void
    {
        if (! auth()->user()?->hasAnyRole(['super_admin', 'rrhh'])) {
            Notification::make()->danger()->title('Sin permiso')->body('Solo el administrador puede cerrar meses.')->send();
            return;
        }

        if (CierreMensual::esCerrado(Carbon::create($anio, $mes, 1))) {
            Notification::make()->warning()->title('El mes ya está cerrado')->send();
            return;
        }

        try {
            $resumen = $this->generarResumen($anio, $mes);

            DB::transaction(function () use ($anio, $mes, $resumen) {
                CierreMensual::updateOrCreate(
                    ['anio' => $anio, 'mes' => $mes],
                    [
                        'estado'           => 'cerrado',
                        'cerrado_por_id'   => auth()->id(),
                        'cerrado_at'       => now(),
                        'reabierto_por_id' => null,
                        'reabierto_at'     => null,
                        'resumen'          => $resumen,
                    ]
                );
            });

            $nombreMes = Carbon::create($anio, $mes, 1)->locale('es')->isoFormat('MMMM YYYY');
            Notification::make()
                ->success()
                ->title("Mes cerrado: {$nombreMes}")
                ->body(count($resumen) . ' empleados incluidos en el resumen.')
                ->send();
        } catch (\Throwable $e) {
            Log::error('Error al cerrar mes', ['anio' => $anio, 'mes' => $mes, 'error' => $e->getMessage()]);
            Notification::make()->danger()->title('Error al cerrar el mes')->body($e->getMessage())->send();
        }
    }

    public function reabrirMes(int $anio, int $mes): void
    {
        if (! auth()->user()?->hasAnyRole(['super_admin', 'rrhh'])) {
            Notification::make()->danger()->title('Sin permiso')->body('Solo el administrador puede reabrir meses cerrados.')->send();
            return;
        }

        if (strlen(trim($this->motivoReapertura)) < 10) {
            Notification::make()->danger()->title('Motivo requerido')->body('Ingresá un motivo de al menos 10 caracteres.')->send();
            return;
        }

        $cierre = CierreMensual::where('anio', $anio)->where('mes', $mes)->first();
        if (! $cierre) {
            Notification::make()->warning()->title('El mes no está cerrado')->send();
            return;
        }

        try {
            DB::transaction(function () use ($cierre) {
                $cierre->update([
                    'estado'           => 'reabierto',
                    'reabierto_por_id' => auth()->id(),
                    'reabierto_at'     => now(),
                    'observacion'      => $this->motivoReapertura,
                ]);
            });

            $this->motivoReapertura = '';

            $nombreMes = Carbon::create($anio, $mes, 1)->locale('es')->isoFormat('MMMM YYYY');
            Notification::make()->success()->title("Mes reabierto: {$nombreMes}")->send();
        } catch (\Throwable $e) {
            Log::error('Error al reabrir mes', ['anio' => $anio, 'mes' => $mes, 'error' => $e->getMessage()]);
            Notification::make()->danger()->title('Error al reabrir el mes')->body($e->getMessage())->send();
        }
    }

    public function reprocesarMes(int $anio, int $mes): void
    {
        if (! auth()->user()?->hasAnyRole(['super_admin', 'rrhh'])) {
            Notification::make()->danger()->title('Sin permiso')->send();
            return;
        }

        $cierre = CierreMensual::where('anio', $anio)->where('mes', $mes)->first();

        if (! $cierre || $cierre->estado !== 'reabierto') {
            Notification::make()->warning()
                ->title('El mes debe estar reabierto')
                ->body('Cerrá el mes primero, luego reabrilo para poder reprocesar.')
                ->send();
            return;
        }

        $desde = Carbon::create($anio, $mes, 1)->toDateString();
        $hasta = Carbon::create($anio, $mes, 1)->endOfMonth()->toDateString();

        $programaciones = \App\Models\ProgramacionTurno::with(['turno'])
            ->where('estado', 'programado')
            ->whereBetween('fecha', [$desde, $hasta])
            ->get();

        if ($programaciones->isEmpty()) {
            Notification::make()->info()->title('Sin turnos pendientes')->body('No hay turnos sin aplicar en este mes.')->send();
            return;
        }

        $empleadoIds = $programaciones->pluck('empleado_id')->unique()->values();

        $ausenciasPorEmpleado = \App\Models\Ausencia::where('estado', 'aprobado')
            ->where('fecha_fin',    '>=', $desde)
            ->where('fecha_inicio', '<=', $hasta)
            ->whereIn('empleado_id', $empleadoIds)
            ->get()
            ->groupBy('empleado_id');

        $creadas  = 0;
        $omitidas = 0;

        foreach ($programaciones as $prog) {
            if (! $prog->turno) { $omitidas++; continue; }

            // Skip FRANCO or any turno without hours — mark aplicado but no fichada
            if (! $prog->turno->hora_entrada || ! $prog->turno->hora_salida) {
                $prog->update(['estado' => 'aplicado']);
                $omitidas++;
                continue;
            }

            $tieneAusencia = ($ausenciasPorEmpleado->get($prog->empleado_id) ?? collect())->first(
                fn ($a) => $a->fecha_inicio->lte($prog->fecha) && $a->fecha_fin->gte($prog->fecha)
            );

            if ($tieneAusencia) { $omitidas++; continue; }

            $existe = \App\Models\Fichada::where('empleado_id', $prog->empleado_id)
                ->where('fecha', $prog->fecha->toDateString())
                ->where('estado_registro', 'activo')
                ->exists();

            if ($existe) { $omitidas++; continue; }

            try {
                DB::transaction(function () use ($prog) {
                    \App\Models\Fichada::create([
                        'empleado_id'     => $prog->empleado_id,
                        'fecha'           => $prog->fecha->toDateString(),
                        'hora_entrada'    => $prog->turno->hora_entrada,
                        'hora_salida'     => $prog->turno->hora_salida,
                        'estado'          => 'normal',
                        'estado_registro' => 'activo',
                        'justificado'     => false,
                        'observacion'     => 'Reprocesado desde cierre: ' . now()->format('d/m/Y H:i'),
                    ]);
                    $prog->update(['estado' => 'aplicado']);
                });
                $creadas++;
            } catch (\Throwable $e) {
                Log::error('Error reprocesando turno desde cierre', [
                    'empleado_id' => $prog->empleado_id,
                    'fecha'       => $prog->fecha,
                    'error'       => $e->getMessage(),
                ]);
                $omitidas++;
            }
        }

        $nombreMes = Carbon::create($anio, $mes, 1)->locale('es')->isoFormat('MMMM YYYY');
        Notification::make()
            ->success()
            ->title("Reproceso completado — {$nombreMes}")
            ->body("{$creadas} fichadas creadas, {$omitidas} omitidas (ya tenían fichada, tenían ausencia aprobada o sin turno).")
            ->send();
    }

    public function verResumen(int $anio, int $mes): void
    {
        $this->mesResumen = "{$anio}-{$mes}";
    }

    public function cerrarResumen(): void
    {
        $this->mesResumen = null;
    }

    public function getResumenActual(): array
    {
        if (! $this->mesResumen) return [];

        [$anio, $mes] = explode('-', $this->mesResumen);
        $cierre = CierreMensual::where('anio', $anio)->where('mes', $mes)->first();

        return $cierre?->resumen ?? [];
    }

    public function exportarPorEmpleado(int $anio, int $mes): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $cierre  = CierreMensual::where('anio', $anio)->where('mes', $mes)->first();
        $resumen = $cierre?->resumen ?? $this->generarResumen($anio, $mes);

        $ids = array_column($resumen, 'empleado_id');

        return (new \App\Exports\ReporteEmpleadosExport($ids, $mes, $anio))
            ->download("reporte_empleados_{$anio}_{$mes}.xlsx");
    }

    public function exportarResumen(int $anio, int $mes): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $cierre = CierreMensual::where('anio', $anio)->where('mes', $mes)->first();
        $resumen = $cierre?->resumen ?? $this->generarResumen($anio, $mes);
        $nombreMes = Carbon::create($anio, $mes, 1)->locale('es')->isoFormat('MMMM YYYY');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Cierre ' . Carbon::create($anio, $mes, 1)->format('m-Y'));

        // Título
        $sheet->setCellValue('A1', 'CIERRE MENSUAL - ' . strtoupper($nombreMes));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 13, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        // Encabezados
        $headers = [
            'A' => 'Legajo', 'B' => 'Apellido', 'C' => 'Nombre', 'D' => 'Sector',
            'E' => 'Días Trab.', 'F' => 'Hs. Ordinarias', 'G' => 'Hs. Extra 50%', 'H' => 'Hs. Extra 100%',
            'I' => 'Aus. Total', 'J' => 'Vacaciones', 'K' => 'Enfermedad',
            'L' => 'ART', 'M' => 'Otras Aus.', 'N' => 'Tardanzas', 'O' => 'Min. Tardanza',
            'P' => 'Días Franco', 'Q' => 'Fecha Egreso', 'R' => 'Motivo Baja',
        ];
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}2", $label);
        }
        $sheet->getStyle('A2:R2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ]);
        $sheet->mergeCells('A1:R1');

        // Datos
        $row = 3;
        foreach ($resumen as $emp) {
            $ausencias = $emp['ausencias_por_tipo'] ?? [];
            $otras = max(0, array_sum($ausencias)
                - ($ausencias['vacaciones'] ?? 0)
                - ($ausencias['licencia_medica'] ?? 0) - ($ausencias['enfermo'] ?? 0)
                - ($ausencias['art'] ?? 0));

            $sheet->setCellValue("A{$row}", $emp['legajo'] ?? '');
            $sheet->setCellValue("B{$row}", strtoupper($emp['apellido'] ?? ''));
            $sheet->setCellValue("C{$row}", $emp['nombre'] ?? '');
            $sheet->setCellValue("D{$row}", $emp['sector'] ?? '');
            $sheet->setCellValue("E{$row}", $emp['dias_trabajados'] ?? 0);
            $sheet->setCellValue("F{$row}", $this->hhMM($emp['horas_ordinarias'] ?? 0));
            $sheet->setCellValue("G{$row}", $this->hhMM($emp['horas_extra_50'] ?? 0));
            $sheet->setCellValue("H{$row}", $this->hhMM($emp['horas_extra_100'] ?? 0));
            $sheet->setCellValue("I{$row}", $emp['dias_ausencia_total'] ?? 0);
            $sheet->setCellValue("J{$row}", $ausencias['vacaciones'] ?? 0);
            $sheet->setCellValue("K{$row}", ($ausencias['licencia_medica'] ?? 0) + ($ausencias['enfermo'] ?? 0));
            $sheet->setCellValue("L{$row}", $ausencias['art'] ?? 0);
            $sheet->setCellValue("M{$row}", $otras);
            $sheet->setCellValue("N{$row}", $emp['cant_tardanzas'] ?? 0);
            $sheet->setCellValue("O{$row}", $emp['min_tardanza_total'] ?? 0);
            $sheet->setCellValue("P{$row}", $emp['dias_franco'] ?? 0);
            $sheet->setCellValue("Q{$row}", $emp['fecha_baja'] ?? '');
            $sheet->setCellValue("R{$row}", $emp['motivo_baja'] ?? '');

            // Resaltar fila si el empleado se fue durante el período
            if (! empty($emp['fecha_baja'])) {
                $sheet->getStyle("A{$row}:R{$row}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFFF3CD');
            }

            $sheet->getStyle("A{$row}:R{$row}")->getBorders()
                ->getAllBorders()->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setARGB('FFE5E7EB');
            $row++;
        }

        // Autosize columnas
        foreach (range('A', 'R') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = "cierre_{$anio}_{$mes}.xlsx";
        $writer   = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // ─────────────────────────────────────────────────────────────
    // Generación del resumen
    // ─────────────────────────────────────────────────────────────

    private function generarResumen(int $anio, int $mes): array
    {
        $desde = Carbon::create($anio, $mes, 1)->toDateString();
        $hasta = Carbon::create($anio, $mes, 1)->endOfMonth()->toDateString();

        // Empleados que estuvieron activos en algún momento del período:
        // - activos actualmente, O
        // - dados de baja durante o después del inicio del período (trabajaron parte del mes)
        $empleados = \App\Models\Empleado::where(function ($q) use ($desde) {
                $q->where('activo', true)
                  ->orWhere(fn ($q2) => $q2->where('activo', false)->where('fechaBaja', '>=', $desde));
            })
            ->where(fn ($q) => $q->whereNull('fechaIngreso')->orWhere('fechaIngreso', '<=', $hasta))
            ->with(['sector', 'turno'])
            ->orderBy('apellido')
            ->orderBy('nombre')
            ->get()
            ->keyBy('id');

        // Todas las fichadas del período (activas)
        $fichadasPorEmp = Fichada::whereBetween('fecha', [$desde, $hasta])
            ->where('estado_registro', 'activo')
            ->whereIn('empleado_id', $empleados->keys())
            ->get()
            ->groupBy('empleado_id');

        // Todas las ausencias del período
        $ausenciasPorEmp = Ausencia::where('fecha_inicio', '<=', $hasta)
            ->where('fecha_fin', '>=', $desde)
            ->where('estado', '!=', 'rechazado')
            ->whereIn('empleado_id', $empleados->keys())
            ->get()
            ->groupBy('empleado_id');

        // Programaciones del período (para calcular horas esperadas en días de ausencia)
        $progsPorEmpFecha = \App\Models\ProgramacionTurno::with('turno')
            ->where('estado', '!=', 'cancelado')
            ->whereBetween('fecha', [$desde, $hasta])
            ->whereIn('empleado_id', $empleados->keys())
            ->get()
            ->groupBy(fn ($p) => $p->empleado_id . '_' . $p->fecha->toDateString());

        // Pre-índice: días cubiertos por ausencia por empleado (para calcular francos)
        $diasAusenciaPorEmp = [];
        foreach ($ausenciasPorEmp as $empId => $ausencias) {
            foreach ($ausencias as $aus) {
                $cur = Carbon::parse($aus->fecha_inicio);
                $fin = Carbon::parse($aus->fecha_fin);
                while ($cur->lte($fin)) {
                    $f = $cur->toDateString();
                    if ($f >= $desde && $f <= $hasta) {
                        $diasAusenciaPorEmp[$empId][$f] = true;
                    }
                    $cur->addDay();
                }
            }
        }

        // Pre-índice: días con fichada por empleado
        $diasFichadaPorEmp = [];
        foreach ($fichadasPorEmp as $empId => $fichadas) {
            foreach ($fichadas as $fichada) {
                $f = $fichada->fecha instanceof Carbon
                    ? $fichada->fecha->toDateString()
                    : substr((string) $fichada->fecha, 0, 10);
                $diasFichadaPorEmp[$empId][$f] = true;
            }
        }

        $resumen = [];

        foreach ($empleados as $empId => $emp) {
            $diasTrabajados  = 0;
            $horasOrdinarias = 0.0;
            $horasExtra50    = 0.0;
            $horasExtra100   = 0.0;
            $cantTardanzas   = 0;
            $minTardanza     = 0;

            foreach ($fichadasPorEmp->get($empId, collect()) as $fichada) {
                $fechaFichada = $fichada->fecha instanceof Carbon
                    ? $fichada->fecha->toDateString()
                    : substr((string) $fichada->fecha, 0, 10);

                // Si hay ausencia aprobada ese día, no contar como día trabajado
                if (isset($diasAusenciaPorEmp[$empId][$fechaFichada])) {
                    continue;
                }

                $estado = $fichada->estado instanceof \BackedEnum
                    ? $fichada->estado
                    : EstadoFichada::tryFrom($fichada->estado);

                if ($estado && $estado->esPresencia() && $fichada->hora_entrada && $fichada->hora_salida) {
                    $diasTrabajados++;
                    $calc = CalculadorHorasService::calcular($fichada);
                    $horasOrdinarias += $calc['horas_ordinarias'];
                    $horasExtra50    += $calc['horas_extra_50'];
                    $horasExtra100   += $calc['horas_extra_100'];
                }

                if (($fichada->minutos_tardanza ?? 0) > 0 && ! $fichada->justificado) {
                    $cantTardanzas++;
                    $minTardanza += $fichada->minutos_tardanza;
                }
            }

            // Ausencias del período para este empleado
            $ausenciasTipo      = [];
            $horasAusenciaTipo  = [];
            $totalAusencias     = 0;

            foreach ($ausenciasPorEmp->get($empId, collect()) as $aus) {
                $inicio = Carbon::parse(max($aus->fecha_inicio, $desde));
                $fin    = Carbon::parse(min($aus->fecha_fin,   $hasta));

                // Vacaciones: todos los días calendario con turno prog → turno base como fallback
                // Licencias y otras: solo días con turno programado que tenga horas
                $esVacaciones = ($aus->tipo === 'vacaciones');
                $dias = 0;
                $dia  = $inicio->copy();
                while ($dia->lte($fin)) {
                    $dias++;

                    $key       = $empId . '_' . $dia->toDateString();
                    $prog      = ($progsPorEmpFecha->get($key) ?? collect())->first();
                    $turnoCalc = null;
                    if ($prog && $prog->turno && $prog->turno->hora_entrada && $prog->turno->hora_salida) {
                        // Turno programado con horas → siempre lo usamos
                        $turnoCalc = $prog->turno;
                    } elseif ($emp->turno && $emp->turno->hora_entrada && $emp->turno->hora_salida) {
                        // Sin prog: usar turno base para cualquier tipo de ausencia
                        // Con prog FRANCO: usar turno base solo para vacaciones
                        $sinProg = ! ($prog && $prog->turno);
                        if ($sinProg || $esVacaciones) {
                            $turnoCalc = $emp->turno;
                        }
                    }

                    if ($turnoCalc) {
                        $entDt = Carbon::parse($dia->toDateString() . ' ' . $turnoCalc->hora_entrada);
                        $salDt = Carbon::parse($dia->toDateString() . ' ' . $turnoCalc->hora_salida);
                        $fr    = \App\Services\CalculadorHorasService::calcularFranjas($entDt, $salDt);
                        $tipo  = $aus->tipo ?? 'otro';
                        $horasAusenciaTipo[$tipo] = ($horasAusenciaTipo[$tipo] ?? 0.0) + ($fr['total'] ?? 0.0);
                    }

                    $dia->addDay();
                }

                $tipo = $aus->tipo ?? 'otro';
                $ausenciasTipo[$tipo] = ($ausenciasTipo[$tipo] ?? 0) + $dias;
                $totalAusencias += $dias;
            }

            // Francos: días del período sin fichada ni ausencia
            $diasFranco   = 0;
            $empDesde     = $emp->fechaIngreso ? max($emp->fechaIngreso->toDateString(), $desde) : $desde;
            $empHasta     = $emp->fechaBaja    ? min($emp->fechaBaja->toDateString(),    $hasta) : $hasta;
            $cursorFranco = Carbon::parse($empDesde);
            $finFranco    = Carbon::parse($empHasta);
            while ($cursorFranco->lte($finFranco)) {
                $f = $cursorFranco->toDateString();
                if (! isset($diasFichadaPorEmp[$empId][$f]) && ! isset($diasAusenciaPorEmp[$empId][$f])) {
                    $diasFranco++;
                }
                $cursorFranco->addDay();
            }

            $resumen[] = [
                'empleado_id'        => $empId,
                'legajo'             => $emp->legajo,
                'apellido'           => $emp->apellido,
                'nombre'             => $emp->nombre,
                'sector'             => $emp->sector?->nombre ?? '',
                'dias_trabajados'    => $diasTrabajados,
                'horas_ordinarias'   => round($horasOrdinarias, 2),
                'horas_extra_50'     => round($horasExtra50,    2),
                'horas_extra_100'    => round($horasExtra100,   2),
                'cant_tardanzas'     => $cantTardanzas,
                'min_tardanza_total' => $minTardanza,
                'dias_ausencia_total'    => $totalAusencias,
                'ausencias_por_tipo'    => $ausenciasTipo,
                'horas_ausencia_por_tipo' => array_map(fn ($h) => round($h, 2), $horasAusenciaTipo),
                'dias_franco'           => $diasFranco,
                'fecha_baja'         => $emp->fechaBaja?->format('d/m/Y'),
                'motivo_baja'        => $emp->motivoBaja?->getLabel()
                                        . ($emp->motivoBajaDetalle ? ': ' . $emp->motivoBajaDetalle : ''),
            ];
        }

        usort($resumen, fn ($a, $b) => strcmp($a['apellido'], $b['apellido']));

        return $resumen;
    }

    private function hhMM(float $h): string
    {
        if ($h <= 0) return '0:00';
        $m = (int) round($h * 60);
        return sprintf('%d:%02d', intdiv($m, 60), $m % 60);
    }
}
