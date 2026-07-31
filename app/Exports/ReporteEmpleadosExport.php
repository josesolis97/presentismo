<?php

namespace App\Exports;

use App\Enums\EstadoFichada;
use App\Models\Ausencia;
use App\Models\Empleado;
use App\Models\Fichada;
use App\Models\Objetivo;
use App\Models\ProgramacionTurno;
use App\Services\CalculadorHorasService;
use App\Services\FeriadoService;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Genera un Excel con una hoja por empleado en formato vertical:
 * una fila por día del mes con turno programado, fichada real y horas.
 */
class ReporteEmpleadosExport
{
    private static array $meses = [
        '', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre',
    ];

    private static array $diasNombres = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

    private static array $estadoLabels = [
        'normal'         => 'Presente',
        'extra'          => 'Presente',
        'feriado'        => 'Feriado',
        'franco_trab'    => 'Franco Trab.',
        'aca'            => 'ACA',
        'asa'            => 'ASA',
        'suspension'     => 'Suspensión',
        'enfermo'        => 'Enfermedad',
        'accidente'      => 'Accidente',
        'art'            => 'ART',
        'vacaciones'     => 'Vacaciones',
        'lic_sin_goce'   => 'Lic. s/goce',
        'licencia'       => 'Licencia',
        'upsra_diurna'   => 'Presente',
        'upsra_nocturna' => 'Presente',
    ];

    public function __construct(
        private array $empleadoIds,
        private int   $mes,
        private int   $anio
    ) {}

    public function download(string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0); // quitar hoja vacía inicial

        $desde = Carbon::create($this->anio, $this->mes, 1)->toDateString();
        $hasta = Carbon::create($this->anio, $this->mes, 1)->endOfMonth()->toDateString();

        // Cargar todos los datos en memoria (evitar N+1)
        $empleados = Empleado::whereIn('id', $this->empleadoIds)
            ->with(['sector', 'turno'])
            ->orderByRaw('legajo::integer ASC')
            ->get();

        $objetivos = Objetivo::all()->keyBy('id');

        $fichadasPorEmp = Fichada::whereIn('empleado_id', $this->empleadoIds)
            ->whereBetween('fecha', [$desde, $hasta])
            ->where('estado_registro', 'activo')
            ->get()
            ->groupBy('empleado_id');

        $progsPorEmp = ProgramacionTurno::whereIn('empleado_id', $this->empleadoIds)
            ->whereBetween('fecha', [$desde, $hasta])
            ->where('estado', '!=', 'cancelado')
            ->with('turno')
            ->get()
            ->groupBy('empleado_id');

        $ausenciasPorEmp = Ausencia::whereIn('empleado_id', $this->empleadoIds)
            ->where('fecha_inicio', '<=', $hasta)
            ->where('fecha_fin', '>=', $desde)
            ->where('estado', '!=', 'rechazado')
            ->get()
            ->groupBy('empleado_id');

        $totalDias = Carbon::create($this->anio, $this->mes, 1)->daysInMonth;

        $sheetIdx = 0;
        foreach ($empleados as $emp) {
            $fichadasEmp  = $fichadasPorEmp->get($emp->id, collect())->groupBy(fn ($f) => substr((string)$f->fecha, 0, 10));
            $progsEmp     = $progsPorEmp->get($emp->id, collect())->groupBy(fn ($p) => substr((string)$p->fecha, 0, 10));
            $ausenciasEmp = $ausenciasPorEmp->get($emp->id, collect());

            // Omitir empleados sin ningún dato en el mes
            if ($fichadasEmp->isEmpty() && $progsEmp->isEmpty() && $ausenciasEmp->isEmpty()) continue;

            $sheet  = $spreadsheet->createSheet($sheetIdx++);
            $titulo = mb_substr(strtoupper($emp->apellido) . ' ' . $emp->nombre, 0, 31);
            $sheet->setTitle($titulo);

            // Expandir ausencias a días — todos los días calendario del período dentro del mes
            $ausenciasDias = [];
            foreach ($ausenciasEmp as $aus) {
                $cursor = Carbon::parse($aus->fecha_inicio);
                $fin    = Carbon::parse($aus->fecha_fin);
                while ($cursor->lessThanOrEqualTo($fin)) {
                    $ds = $cursor->toDateString();
                    if ($ds >= $desde && $ds <= $hasta) {
                        $ausenciasDias[$ds] = $aus;
                    }
                    $cursor->addDay();
                }
            }

            $this->buildSheet($sheet, $emp, $objetivos, $fichadasEmp, $progsEmp, $ausenciasDias, $ausenciasEmp, $totalDias);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // ─────────────────────────────────────────────────────────────

    private function buildSheet(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        Empleado $emp,
        \Illuminate\Support\Collection $objetivos,
        \Illuminate\Support\Collection $fichadas,
        \Illuminate\Support\Collection $progs,
        array    $ausenciasDias,
        \Illuminate\Support\Collection $ausenciasEmp,
        int      $totalDias
    ): void {
        $objetivo      = $emp->objetivoId ? $objetivos->get($emp->objetivoId) : null;
        $objetivoLabel = $objetivo
            ? trim(($objetivo->codigoObjetivo ? $objetivo->codigoObjetivo . ' ' : '') . $objetivo->nombre)
            : ($emp->sector?->nombre ?? '');

        $empresa   = 'CAS TECNOLOGIA Y SEGURIDAD SRL';
        $mesNombre = self::$meses[$this->mes] . ' ' . $this->anio;
        $empNombre = strtoupper($emp->legajo . ' - ' . $emp->apellido . ' ' . $emp->nombre);

        // Columnas: A=Fecha B=Día C=Objetivo D=Turno E=Estado F=Ingreso G=Egreso
        //           H=Total Hs  I=Diurnas  J=Nocturnas  K=Feriado  L=Detalle
        $lastCol = 'L';

        // ── Encabezado
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', $empresa);
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', $empNombre . '   –   ' . strtoupper($mesNombre));

        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 11, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(18);
        $sheet->getRowDimension(2)->setRowHeight(16);

        // ── Cabecera de columnas (fila 3)
        $headers = [
            'A' => 'Fecha',    'B' => 'Día',       'C' => 'Objetivo', 'D' => 'Turno',
            'E' => 'Estado',   'F' => 'Ingreso',    'G' => 'Egreso',
            'H' => 'Total Hs', 'I' => 'Diurnas',   'J' => 'Nocturnas',
            'K' => 'Feriado',  'L' => 'Detalle',
        ];
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}3", $label);
        }
        $sheet->getStyle("A3:{$lastCol}3")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 9],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF374151']]],
        ]);

        // ── Acumuladores de totales
        $totHoras    = 0.0;
        $totDiurnas  = 0.0;
        $totNoct     = 0.0;
        $totFeriado  = 0.0;
        $totNorm     = 0.0;
        $totExtra50  = 0.0;
        $totExtra100 = 0.0;
        $ausenciasHoras = []; // keyed by tipo

        // ── Filas de días (fila 4 en adelante)
        $row = 4;
        for ($d = 1; $d <= $totalDias; $d++) {
            $fecha     = Carbon::create($this->anio, $this->mes, $d);
            $fechaS    = $fecha->toDateString();
            $esDomingo = $fecha->dayOfWeek === Carbon::SUNDAY;
            $esFeriado = FeriadoService::esFeriado($fecha);

            $progsDelDia = $progs->get($fechaS) ?? collect();
            $fichsDelDia = $fichadas->get($fechaS) ?? collect();
            $prog    = $progsDelDia->first();
            $fichada = $fichsDelDia->first();
            $turno   = $prog?->turno;

            $progObj     = $prog?->objetivo_id ? $objetivos->get($prog->objetivo_id) : null;
            $diaObjetivo = $progObj
                ? trim(($progObj->codigoObjetivo ? $progObj->codigoObjetivo . ' ' : '') . $progObj->nombre)
                : $objetivoLabel;

            $turnoLabel  = $turno
                ? $this->formatHora($prog->hora_entrada_custom ?? $turno->hora_entrada) . ' '
                  . $this->formatHora($prog->hora_salida_custom ?? $turno->hora_salida)
                : '';
            $estadoLabel = 'Franco';
            $ingreso = $egreso = $detalle = '';
            $hsLabel = $diurLabel = $noctLabel = $ferLabel = '';

            if (isset($ausenciasDias[$fechaS])) {
                // Ausencia takes priority over fichada
                $aus = $ausenciasDias[$fechaS];
                $estadoLabel = Ausencia::tipos()[$aus->tipo] ?? ucfirst(str_replace('_', ' ', $aus->tipo));

                // Sum absence hours across all shifts on this day
                $esVacaciones   = ($aus->tipo === 'vacaciones');
                $tipo           = $aus->tipo ?? 'otro';
                $progsConHoras  = $progsDelDia->filter(
                    fn ($p) => ($p->hora_entrada_custom && $p->hora_salida_custom)
                            || ($p->turno && $p->turno->hora_entrada && $p->turno->hora_salida)
                );

                if ($progsConHoras->isNotEmpty()) {
                    foreach ($progsConHoras as $p) {
                        $entDt = Carbon::parse($fechaS . ' ' . ($p->hora_entrada_custom ?? $p->turno->hora_entrada));
                        $salDt = Carbon::parse($fechaS . ' ' . ($p->hora_salida_custom  ?? $p->turno->hora_salida));
                        if ($salDt->lessThanOrEqualTo($entDt)) $salDt->addDay();
                        $fr = CalculadorHorasService::calcularFranjas($entDt, $salDt);
                        $ausenciasHoras[$tipo] = ($ausenciasHoras[$tipo] ?? 0.0) + ($fr['total'] ?? 0.0);
                    }
                } elseif ($emp->turno && $emp->turno->hora_entrada && $emp->turno->hora_salida) {
                    $sinProgTurno = $progsDelDia->isEmpty() || ! ($turno);
                    if ($sinProgTurno || $esVacaciones) {
                        $entDt = Carbon::parse($fechaS . ' ' . $emp->turno->hora_entrada);
                        $salDt = Carbon::parse($fechaS . ' ' . $emp->turno->hora_salida);
                        if ($salDt->lessThanOrEqualTo($entDt)) $salDt->addDay();
                        $fr = CalculadorHorasService::calcularFranjas($entDt, $salDt);
                        $ausenciasHoras[$tipo] = ($ausenciasHoras[$tipo] ?? 0.0) + ($fr['total'] ?? 0.0);
                    }
                }
            } elseif ($fichada) {
                $estadoRaw   = $fichada->estado instanceof \BackedEnum ? $fichada->estado->value : (string)$fichada->estado;
                $estadoLabel = self::$estadoLabels[$estadoRaw] ?? ucfirst($estadoRaw);

                $esPresencia = $fichada->estado instanceof \BackedEnum
                    ? $fichada->estado->esPresencia()
                    : (EstadoFichada::tryFrom($estadoRaw)?->esPresencia() ?? false);

                if ($esPresencia && $fichada->hora_entrada && $fichada->hora_salida) {
                    $ingreso = $this->formatHora($fichada->hora_entrada);
                    $egreso  = $this->formatHora($fichada->hora_salida);

                    $calc = CalculadorHorasService::calcular($fichada);
                    $hs   = $calc['horas_trabajadas'] ?? 0;

                    $entradaDt = Carbon::parse($fechaS . ' ' . $fichada->hora_entrada);
                    $salidaDt  = Carbon::parse($fechaS . ' ' . $fichada->hora_salida);
                    if ($salidaDt->lessThanOrEqualTo($entradaDt)) $salidaDt->addDay();
                    $franjas = CalculadorHorasService::calcularFranjas($entradaDt, $salidaDt);

                    $fer = $calc['horas_feriado'] ?? 0;

                    // Valores por fila
                    $hsLabel   = $this->decimalToHHMM($hs);
                    $diurLabel = $this->decimalToHHMM($franjas['diurnas']);
                    $noctLabel = $this->decimalToHHMM($franjas['nocturnas']);
                    $ferLabel  = $this->decimalToHHMM($fer);

                    // Acumuladores
                    $totHoras    += $hs;
                    $totDiurnas  += $franjas['diurnas'];
                    $totNoct     += $franjas['nocturnas'];
                    $totFeriado  += $fer;
                    $totNorm     += $calc['horas_ordinarias'];
                    $totExtra50  += $calc['horas_extra_50'];
                    $totExtra100 += $calc['horas_extra_100'];

                    if (($fichada->minutos_tardanza ?? 0) > 0) {
                        $detalle = 'Tard. ' . $fichada->minutos_tardanza . 'min';
                    }
                }
            } elseif ($prog) {
                $estadoLabel = 'Sin fichar';
            }

            // Append programacion observation (works for any status: presente, sin fichar, etc.)
            if ($prog?->observacion) {
                $detalle = $prog->observacion . ($detalle !== '' ? ' | ' . $detalle : '');
            }

            // Color de fila
            $bgColor = 'FFFFFFFF';
            if ($esFeriado)                        $bgColor = 'FFFFF1F2';
            elseif ($esDomingo)                    $bgColor = 'FFFFF9F0';
            elseif ($estadoLabel === 'Franco')      $bgColor = 'FFF8FAFC';

            $fontColor = $esDomingo ? 'FFDC2626' : 'FF374151';

            $sheet->setCellValue("A{$row}", $fecha->format('d/m/Y'));
            $sheet->setCellValue("B{$row}", self::$diasNombres[$fecha->dayOfWeek]);
            $sheet->setCellValue("C{$row}", $diaObjetivo);
            $sheet->setCellValue("D{$row}", $turnoLabel);
            $sheet->setCellValue("E{$row}", $estadoLabel);
            $sheet->setCellValue("F{$row}", $ingreso);
            $sheet->setCellValue("G{$row}", $egreso);
            $sheet->setCellValue("H{$row}", $hsLabel);
            $sheet->setCellValue("I{$row}", $diurLabel);
            $sheet->setCellValue("J{$row}", $noctLabel);
            $sheet->setCellValue("K{$row}", $ferLabel);
            $sheet->setCellValue("L{$row}", $detalle);

            $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                'font'    => ['size' => 9, 'color' => ['argb' => $fontColor]],
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bgColor]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFEDEFF2']]],
            ]);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$row}:K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $row++;
        }

        // ── Fila separadora
        $row++;

        // ── Fila de totales (mismas columnas H I J K)
        $totalesStyle = [
            'font'    => ['bold' => true, 'size' => 9, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF374151']]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ];

        $sheet->mergeCells("A{$row}:G{$row}");
        $sheet->setCellValue("A{$row}", 'TOTALES DEL MES');
        $sheet->setCellValue("H{$row}", $this->decimalToHHMM($totHoras));
        $sheet->setCellValue("I{$row}", $this->decimalToHHMM($totDiurnas));
        $sheet->setCellValue("J{$row}", $this->decimalToHHMM($totNoct));
        $sheet->setCellValue("K{$row}", $this->decimalToHHMM($totFeriado));
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray($totalesStyle);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $row++;

        // ── Desglose de horas por tipo de pago
        $desglose = [
            'Normales'      => $totNorm,
            'Hs. Extra 50%' => $totExtra50,
        ];
        $desgloseStyle = [
            'font'    => ['bold' => true, 'size' => 9, 'color' => ['argb' => 'FF1E3A5F']],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ];
        foreach ($desglose as $label => $valor) {
            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("H{$row}", $this->decimalToHHMM($valor));
            $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray($desgloseStyle);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }

        // ── Extra +200hs
        $excedente200 = max(0.0, $totHoras - 200.0);
        if ($excedente200 > 0) {
            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", 'Extra +200hs');
            $sheet->setCellValue("H{$row}", $this->decimalToHHMM($excedente200));
            $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                'font'    => ['bold' => true, 'size' => 9, 'color' => ['argb' => 'FFDC2626']],
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFFF1F2']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFFCA5A5']]],
            ]);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }

        // ── Desglose de horas por tipo de ausencia
        foreach ($ausenciasHoras as $tipo => $horas) {
            if ($horas <= 0) continue;
            $label = Ausencia::tipos()[$tipo] ?? ucfirst(str_replace('_', ' ', $tipo));
            $sheet->mergeCells("A{$row}:G{$row}");
            $sheet->setCellValue("A{$row}", $label);
            $sheet->setCellValue("H{$row}", $this->decimalToHHMM($horas));
            $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray($desgloseStyle);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }

        // ── Tabla de ausencias con detalle (tipo, fechas, días, estado, motivo)
        if ($ausenciasEmp->isNotEmpty()) {
            $row++; // fila separadora

            // Título de sección
            $sheet->mergeCells("A{$row}:{$lastCol}{$row}");
            $sheet->setCellValue("A{$row}", 'AUSENCIAS Y LICENCIAS — ' . strtoupper(self::$meses[$this->mes] . ' ' . $this->anio));
            $sheet->getStyle("A{$row}")->applyFromArray([
                'font'      => ['bold' => true, 'size' => 9, 'color' => ['argb' => 'FF1D4ED8']],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFEFF6FF']],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFBFDBFE']]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT],
            ]);
            $row++;

            // Cabecera de la tabla
            $ausHeaders = ['A' => 'Tipo', 'B' => 'Desde', 'C' => 'Hasta', 'D' => 'Días', 'E' => 'Estado', 'F' => 'Motivo / Detalle'];
            $sheet->mergeCells("F{$row}:{$lastCol}{$row}");
            foreach ($ausHeaders as $col => $label) {
                $sheet->setCellValue("{$col}{$row}", $label);
            }
            $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                'font'      => ['bold' => true, 'size' => 8, 'color' => ['argb' => 'FFFFFFFF']],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E40AF']],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF1E40AF']]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $row++;

            $tiposLabels  = Ausencia::tipos();
            $estadosLabels = Ausencia::estados();
            $ausRowStyle = [
                'font'    => ['size' => 8, 'color' => ['argb' => 'FF1F2937']],
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFEFF6FF']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFBFDBFE']]],
            ];

            foreach ($ausenciasEmp->sortBy('fecha_inicio') as $aus) {
                $dias = $aus->fecha_inicio && $aus->fecha_fin
                    ? ((int) $aus->fecha_inicio->diffInDays($aus->fecha_fin) + 1) . ' d'
                    : '—';

                $sheet->setCellValue("A{$row}", $tiposLabels[$aus->tipo] ?? ucfirst(str_replace('_', ' ', $aus->tipo)));
                $sheet->setCellValue("B{$row}", Carbon::parse($aus->fecha_inicio)->locale('es')->isoFormat('ddd. DD/MM/YYYY'));
                $sheet->setCellValue("C{$row}", Carbon::parse($aus->fecha_fin)->locale('es')->isoFormat('ddd. DD/MM/YYYY'));
                $sheet->setCellValue("D{$row}", $dias);
                $sheet->setCellValue("E{$row}", $estadosLabels[$aus->estado] ?? ucfirst($aus->estado));
                $sheet->mergeCells("F{$row}:{$lastCol}{$row}");
                $sheet->setCellValue("F{$row}", $aus->motivo ?? '');

                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray($ausRowStyle);
                $sheet->getStyle("D{$row}:E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $row++;
            }
        }

        // ── Anchos de columna
        $sheet->getColumnDimension('A')->setWidth(11);
        $sheet->getColumnDimension('B')->setWidth(10);
        $sheet->getColumnDimension('C')->setWidth(22);
        $sheet->getColumnDimension('D')->setWidth(13);
        $sheet->getColumnDimension('E')->setWidth(13);
        $sheet->getColumnDimension('F')->setWidth(8);
        $sheet->getColumnDimension('G')->setWidth(8);
        $sheet->getColumnDimension('H')->setWidth(9);
        $sheet->getColumnDimension('I')->setWidth(9);
        $sheet->getColumnDimension('J')->setWidth(9);
        $sheet->getColumnDimension('K')->setWidth(9);
        $sheet->getColumnDimension('L')->setWidth(14);
    }

    // ─────────────────────────────────────────────────────────────

    private function formatHora(?string $hora): string
    {
        if (! $hora) return '';
        $parts = explode(':', $hora);
        return sprintf('%02d:%02d', (int)$parts[0], (int)($parts[1] ?? 0));
    }

    private function decimalToHHMM(float $horas): string
    {
        if ($horas <= 0) return '';
        $totalMin = (int) round($horas * 60);
        return sprintf('%d:%02d', intdiv($totalMin, 60), $totalMin % 60);
    }
}
