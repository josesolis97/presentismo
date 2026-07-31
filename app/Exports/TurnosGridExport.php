<?php

namespace App\Exports;

use App\Models\Ausencia;
use App\Models\ProgramacionTurno;
use App\Services\FeriadoService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Genera el Excel de control de presentismo en el formato BASE.xlsx:
 * - 2 filas por empleado (entrada / salida)
 * - Mes dividido en 2 secciones (días 1-15 y 16-fin)
 * - Tiempos como decimal Excel (hora/24), formato h:mm
 * - Ausencias con etiqueta corta (vac, enf, art, etc.)
 */
class TurnosGridExport
{
    private static array $ausenciaLabels = [
        'vacaciones'             => 'vac',
        'licencia_medica'        => 'enf',
        'art'                    => 'art',
        'licencia_con_goce'      => 'lcg',
        'licencia_sin_goce'      => 'lsg',
        'ausencia_justificada'   => 'aj',
        'ausencia_injustificada' => 'ai',
        'permiso'                => 'per',
        'duelo'                  => 'due',
        'maternidad'             => 'mat',
        'paternidad'             => 'pat',
        'matrimonio'             => 'cas',
        'examen'                 => 'exm',
        'mudanza'                => 'mud',
    ];

    private static array $diasCortos = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];

    public function __construct(
        private Collection $empleados,   // Empleado models con ->legajo, ->apellido, ->id
        private int        $mes,
        private int        $anio,
        private string     $titulo,
        private ?int       $objetivoId = null
    ) {}

    public function download(string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($this->titulo, 0, 31));

        $this->buildGrid($sheet);

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // ──────────────────────────────────────────────────────────────
    // Construcción de la grilla
    // ──────────────────────────────────────────────────────────────

    private function buildGrid(Worksheet $sheet): void
    {
        $meses = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
                  'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];

        $primerDia = Carbon::create($this->anio, $this->mes, 1);
        $ultimoDia = $primerDia->copy()->endOfMonth();
        $totalDias = $ultimoDia->day;

        $titulo = strtoupper($this->titulo) . ' ' . strtoupper($meses[$this->mes]) . '/' . $this->anio;

        // Cargar datos
        $data     = $this->buildData($primerDia, $ultimoDia);
        $feriados = $this->getFeriados($primerDia, $ultimoDia);

        // Sección 1: días 1-15
        $row = 1;
        $this->writeSection($sheet, $row, $titulo, $data, $feriados, 1, 15, $primerDia);
        $row += 3 + $this->empleados->count() * 2 + 1; // title(1)+dates(1)+daynames(1) + emps(2×n) + blank

        // Sección 2: días 16-fin
        $this->writeSection($sheet, $row, $titulo, $data, $feriados, 16, $totalDias, $primerDia);

        // Ajustar ancho columnas
        $sheet->getColumnDimension('A')->setWidth(9);
        $sheet->getColumnDimension('B')->setWidth(22);
        for ($c = 3; $c <= 18; $c++) {
            $sheet->getColumnDimension($this->colLetter($c))->setWidth(7);
        }
    }

    /**
     * Escribe una sección (bloque de fechas) en la hoja.
     */
    private function writeSection(
        Worksheet $sheet,
        int       $startRow,
        string    $titulo,
        array     $data,
        array     $feriados,
        int       $desdeDia,
        int       $hastaDia,
        Carbon    $primerDia
    ): void {
        $diasCount = $hastaDia - $desdeDia + 1;

        // ── Fila 1: título (solo en la primera sección)
        if ($desdeDia === 1) {
            $lastCol = $this->colLetter(2 + $diasCount);
            $sheet->mergeCells("A{$startRow}:{$lastCol}{$startRow}");
            $sheet->setCellValue("A{$startRow}", $titulo);
            $this->styleTitle($sheet, $startRow, $lastCol);
            $startRow++;
        }

        // ── Fila de fechas (ej: 1/3 | 2/3 | ...)
        $sheet->setCellValue("A{$startRow}", 'Legajo');
        $sheet->setCellValue("B{$startRow}", 'Apellido');
        for ($d = $desdeDia; $d <= $hastaDia; $d++) {
            $col = $this->colLetter(2 + ($d - $desdeDia + 1));
            $sheet->setCellValue("{$col}{$startRow}", "{$d}/{$this->mes}");
        }
        $this->styleHeader($sheet, $startRow, $diasCount);
        $startRow++;

        // ── Fila de nombres de día (Dom, Lun, ...)
        $sheet->setCellValue("A{$startRow}", '');
        $sheet->setCellValue("B{$startRow}", '');
        for ($d = $desdeDia; $d <= $hastaDia; $d++) {
            $fecha  = Carbon::create($this->anio, $this->mes, $d);
            $col    = $this->colLetter(2 + ($d - $desdeDia + 1));
            $diaNom = self::$diasCortos[$fecha->dayOfWeek];
            $sheet->setCellValue("{$col}{$startRow}", $diaNom);

            // Marcar domingo en rojo
            if ($fecha->dayOfWeek === Carbon::SUNDAY) {
                $sheet->getStyle("{$col}{$startRow}")->getFont()->getColor()->setARGB('FFDC2626');
            }
            // Marcar feriado con fondo
            if (isset($feriados[$fecha->toDateString()])) {
                $sheet->getStyle("{$col}{$startRow}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFFFF1F2');
            }
        }
        $this->styleDayRow($sheet, $startRow, $diasCount);
        $startRow++;

        // ── Filas de empleados (2 por empleado: entrada y salida)
        foreach ($this->empleados->sortBy('apellido') as $emp) {
            $rowEntrada = $startRow;
            $rowSalida  = $startRow + 1;

            $sheet->setCellValue("A{$rowEntrada}", $emp->legajo);
            $sheet->setCellValue("B{$rowEntrada}", strtoupper($emp->apellido));

            for ($d = $desdeDia; $d <= $hastaDia; $d++) {
                $fecha = Carbon::create($this->anio, $this->mes, $d)->toDateString();
                $col   = $this->colLetter(2 + ($d - $desdeDia + 1));

                $dayData = $data[$emp->id][$fecha] ?? null;
                $esFer   = isset($feriados[$fecha]);

                if (! $dayData) {
                    continue;
                }

                if ($dayData['tipo'] === 'franco') {
                    $sheet->setCellValue("{$col}{$rowEntrada}", 'fc');
                    $this->styleFranco($sheet, "{$col}{$rowEntrada}");
                } elseif ($dayData['tipo'] === 'ausencia') {
                    $sheet->setCellValue("{$col}{$rowEntrada}", $dayData['label']);
                    $this->styleAusencia($sheet, "{$col}{$rowEntrada}");
                } elseif ($dayData['tipo'] === 'turno') {
                    // Entrada
                    if ($dayData['entrada'] !== null) {
                        $sheet->setCellValue("{$col}{$rowEntrada}", $dayData['entrada']);
                        $sheet->getStyle("{$col}{$rowEntrada}")->getNumberFormat()->setFormatCode('h:mm');
                        if ($esFer) $this->styleFeriado($sheet, "{$col}{$rowEntrada}");
                    }
                    // Salida
                    if ($dayData['salida'] !== null) {
                        $sheet->setCellValue("{$col}{$rowSalida}", $dayData['salida']);
                        $sheet->getStyle("{$col}{$rowSalida}")->getNumberFormat()->setFormatCode('h:mm');
                        if ($esFer) $this->styleFeriado($sheet, "{$col}{$rowSalida}");
                    }
                }
            }

            // Estilo filas empleado
            $sheet->getStyle("A{$rowEntrada}:B{$rowEntrada}")->getFont()->setBold(true);
            $lastCol = $this->colLetter(2 + $diasCount);
            $sheet->getStyle("A{$rowEntrada}:{$lastCol}{$rowSalida}")->getBorders()
                ->getAllBorders()->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setARGB('FFE5E7EB');

            $startRow += 2;
        }
    }

    // ──────────────────────────────────────────────────────────────
    // Carga de datos: programaciones + ausencias
    // ──────────────────────────────────────────────────────────────

    private function buildData(Carbon $primero, Carbon $ultimo): array
    {
        $data    = [];
        $empIds  = $this->empleados->pluck('id')->toArray();
        $desde   = $primero->toDateString();
        $hasta   = $ultimo->toDateString();

        // Programaciones de turno
        $programaciones = ProgramacionTurno::whereIn('empleado_id', $empIds)
            ->whereBetween('fecha', [$desde, $hasta])
            ->where('estado', '!=', 'cancelado')
            ->when($this->objetivoId, fn ($q) => $q->where('objetivo_id', $this->objetivoId))
            ->with('turno')
            ->get();

        foreach ($programaciones as $prog) {
            $empId = $prog->empleado_id;
            $fecha = $prog->fecha instanceof Carbon
                ? $prog->fecha->toDateString()
                : substr((string) $prog->fecha, 0, 10);

            $turno = $prog->turno;
            if ($turno && $turno->tipo_turno === 'franco') {
                // Only set franco if nothing else is assigned for this day
                if (! isset($data[$empId][$fecha])) {
                    $data[$empId][$fecha] = ['tipo' => 'franco', 'label' => 'fc'];
                }
            } elseif ($turno && $turno->hora_entrada && $turno->hora_salida) {
                $entradaDec = $this->horaToDecimal($turno->hora_entrada);
                $salidaDec  = $this->horaToDecimal($turno->hora_salida);

                if (! isset($data[$empId][$fecha]) || ($data[$empId][$fecha]['tipo'] ?? '') !== 'turno') {
                    // First shift for this day
                    $data[$empId][$fecha] = [
                        'tipo'    => 'turno',
                        'entrada' => $entradaDec,
                        'salida'  => $salidaDec,
                    ];
                } else {
                    // Additional shift: expand the range (earliest entrada, latest salida)
                    $data[$empId][$fecha]['entrada'] = min($data[$empId][$fecha]['entrada'], $entradaDec);
                    $data[$empId][$fecha]['salida']  = max($data[$empId][$fecha]['salida'],  $salidaDec);
                }
            }
        }

        // Ausencias (sobreescriben si las hay — tiene prioridad)
        $ausencias = Ausencia::whereIn('empleado_id', $empIds)
            ->where('fecha_inicio', '<=', $hasta)
            ->where('fecha_fin',    '>=', $desde)
            ->where('estado', '!=', 'rechazado')
            ->get();

        foreach ($ausencias as $aus) {
            $cursor = Carbon::parse($aus->fecha_inicio);
            $fin    = Carbon::parse($aus->fecha_fin);
            $label  = self::$ausenciaLabels[$aus->tipo] ?? strtolower(substr($aus->tipo, 0, 3));

            while ($cursor->lessThanOrEqualTo($fin)) {
                $fecha = $cursor->toDateString();
                if ($cursor->isWeekday() && $fecha >= $desde && $fecha <= $hasta) {
                    $data[$aus->empleado_id][$fecha] = [
                        'tipo'  => 'ausencia',
                        'label' => $label,
                    ];
                }
                $cursor->addDay();
            }
        }

        // Auto-franco: días sin programación ni ausencia
        $cursor = $primero->copy();
        while ($cursor->lessThanOrEqualTo($ultimo)) {
            $fecha = $cursor->toDateString();
            foreach ($empIds as $empId) {
                if (! isset($data[$empId][$fecha])) {
                    $data[$empId][$fecha] = ['tipo' => 'franco', 'label' => 'fc'];
                }
            }
            $cursor->addDay();
        }

        return $data;
    }

    private function getFeriados(Carbon $primero, Carbon $ultimo): array
    {
        $feriados = [];
        $cursor   = $primero->copy();
        while ($cursor->lessThanOrEqualTo($ultimo)) {
            if (FeriadoService::esFeriado($cursor)) {
                $feriados[$cursor->toDateString()] = true;
            }
            $cursor->addDay();
        }
        return $feriados;
    }

    // ──────────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────────

    /** Convierte "HH:MM:SS" o "HH:MM" a decimal Excel (hora/24). */
    private function horaToDecimal(string $hora): float
    {
        [$h, $m] = array_map('intval', explode(':', $hora));
        return round(($h * 60 + $m) / 1440, 6); // 1440 = 24*60
    }

    /** Convierte índice de columna (1-based) a letra(s) Excel. */
    private function colLetter(int $n): string
    {
        $letter = '';
        while ($n > 0) {
            $rem    = ($n - 1) % 26;
            $letter = chr(65 + $rem) . $letter;
            $n      = (int) (($n - 1) / 26);
        }
        return $letter;
    }

    // ──────────────────────────────────────────────────────────────
    // Estilos
    // ──────────────────────────────────────────────────────────────

    private function styleTitle(Worksheet $sheet, int $row, string $lastCol): void
    {
        $range = "A{$row}:{$lastCol}{$row}";
        $sheet->getStyle($range)->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E40AF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(20);
    }

    private function styleHeader(Worksheet $sheet, int $row, int $diasCount): void
    {
        $lastCol = $this->colLetter(2 + $diasCount);
        $range   = "A{$row}:{$lastCol}{$row}";
        $sheet->getStyle($range)->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ]);
    }

    private function styleDayRow(Worksheet $sheet, int $row, int $diasCount): void
    {
        $lastCol = $this->colLetter(2 + $diasCount);
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 8],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF3F4F6']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
    }

    private function styleFeriado(Worksheet $sheet, string $cell): void
    {
        $sheet->getStyle($cell)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFFFF1F2');
        $sheet->getStyle($cell)->getFont()->getColor()->setARGB('FFDC2626');
    }

    private function styleAusencia(Worksheet $sheet, string $cell): void
    {
        $sheet->getStyle($cell)->applyFromArray([
            'font'      => ['bold' => true, 'italic' => true, 'color' => ['argb' => 'FF6D28D9']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFEDE9FE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
    }

    private function styleFranco(Worksheet $sheet, string $cell): void
    {
        $sheet->getStyle($cell)->applyFromArray([
            'font'      => ['size' => 7, 'color' => ['argb' => 'FF9CA3AF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF3F4F6']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }
}
