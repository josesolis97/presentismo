<?php

namespace App\Filament\Pages;

use App\Models\Ausencia;
use App\Models\Empleado;
use App\Models\Fichada;
use App\Models\Sector;
use Carbon\Carbon;
use Filament\Pages\Page;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteAusentismoPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-chart-bar';
    protected static string|\UnitEnum|null   $navigationGroup = 'Presentismo';
    protected static ?int                    $navigationSort  = 3;
    protected static ?string                 $title           = 'Reporte de Ausentismo';
    protected string                         $view            = 'filament.pages.reporte-ausentismo';

    public int    $mesDesde;
    public int    $anioDesde;
    public int    $mesHasta;
    public int    $anioHasta;
    public string $sector = '';

    public function mount(): void
    {
        $this->mesDesde  = now()->month;
        $this->anioDesde = now()->year;
        $this->mesHasta  = now()->month;
        $this->anioHasta = now()->year;
    }

    public function getSectores(): array
    {
        return Sector::orderBy('nombre')->pluck('nombre', 'id')->toArray();
    }

    private function getPeriodo(): array
    {
        $desde = Carbon::create($this->anioDesde, $this->mesDesde, 1)->toDateString();
        $hasta = Carbon::create($this->anioHasta, $this->mesHasta, 1)->endOfMonth()->toDateString();
        return [$desde, $hasta];
    }

    public function getDatos(): array
    {
        [$desde, $hasta] = $this->getPeriodo();

        $empleados = Empleado::where('activo', true)
            ->with('sector')
            ->when($this->sector, fn ($q) => $q->where('sectorId', $this->sector))
            ->orderBy('apellido')
            ->orderBy('nombre')
            ->get();

        $empIds = $empleados->pluck('id')->toArray();

        // Ausencias del período
        $ausencias = Ausencia::whereIn('empleado_id', $empIds)
            ->where('fecha_inicio', '<=', $hasta)
            ->where('fecha_fin', '>=', $desde)
            ->where('estado', '!=', 'rechazado')
            ->get()
            ->groupBy('empleado_id');

        // Tardanzas del período
        $tardanzas = Fichada::whereIn('empleado_id', $empIds)
            ->whereBetween('fecha', [$desde, $hasta])
            ->where('minutos_tardanza', '>', 0)
            ->where('estado_registro', 'activo')
            ->get()
            ->groupBy('empleado_id');

        $filas = [];

        foreach ($empleados as $emp) {
            $ausEmp  = $ausencias->get($emp->id, collect());
            $tardEmp = $tardanzas->get($emp->id, collect());

            // Calcular días de ausencia por tipo (recortando al período)
            $ausPorTipo = [];
            $totalDiasAus = 0;

            foreach ($ausEmp as $aus) {
                $inicio = Carbon::parse(max($aus->fecha_inicio->toDateString(), $desde));
                $fin    = Carbon::parse(min($aus->fecha_fin->toDateString(), $hasta));
                $dias   = (int) $inicio->diffInDays($fin) + 1;

                $tipo = $aus->tipo ?? 'otro';
                $ausPorTipo[$tipo] = ($ausPorTipo[$tipo] ?? 0) + $dias;
                $totalDiasAus += $dias;
            }

            $cantTardanzas  = $tardEmp->count();
            $minTardTotal   = $tardEmp->sum('minutos_tardanza');

            // Solo incluir empleados con algo que reportar (puede mostrarse todos)
            $filas[] = [
                'empleado_id'       => $emp->id,
                'legajo'            => $emp->legajo,
                'apellido'          => $emp->apellido,
                'nombre'            => $emp->nombre,
                'sector'            => $emp->sector?->nombre ?? '—',
                'dias_ausencia'     => $totalDiasAus,
                'ausencias_por_tipo'=> $ausPorTipo,
                'cant_tardanzas'    => $cantTardanzas,
                'min_tardanza_total'=> $minTardTotal,
            ];
        }

        return $filas;
    }

    public function getResumen(array $datos): array
    {
        $totalEmpleados = count($datos);
        $totalDias      = array_sum(array_column($datos, 'dias_ausencia'));
        $totalTardanzas = array_sum(array_column($datos, 'cant_tardanzas'));
        $totalMinTard   = array_sum(array_column($datos, 'min_tardanza_total'));

        // Calcular días laborales del período para tasa de ausentismo
        [$desde, $hasta] = $this->getPeriodo();
        $diasLaborales = 0;
        $cursor = Carbon::parse($desde);
        $fin    = Carbon::parse($hasta);
        while ($cursor->lessThanOrEqualTo($fin)) {
            if (! in_array($cursor->dayOfWeek, [Carbon::SATURDAY, Carbon::SUNDAY])) {
                $diasLaborales++;
            }
            $cursor->addDay();
        }

        $diasEsperados = $totalEmpleados * $diasLaborales;
        $tasaAusentismo = $diasEsperados > 0
            ? round($totalDias / $diasEsperados * 100, 2)
            : 0;

        return compact('totalEmpleados', 'totalDias', 'totalTardanzas', 'totalMinTard', 'tasaAusentismo', 'diasLaborales');
    }

    public function exportarExcel(): StreamedResponse
    {
        $datos   = $this->getDatos();
        [$desde, $hasta] = $this->getPeriodo();
        $titulo  = 'REPORTE DE AUSENTISMO — ' . Carbon::parse($desde)->locale('es')->isoFormat('MMMM YYYY');
        if ($desde !== $hasta) {
            $titulo .= ' a ' . Carbon::parse($hasta)->locale('es')->isoFormat('MMMM YYYY');
        }

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Ausentismo');

        // Título
        $sheet->mergeCells('A1:L1');
        $sheet->setCellValue('A1', strtoupper($titulo));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        // Encabezados
        $headers = [
            'A' => 'Legajo', 'B' => 'Apellido', 'C' => 'Nombre', 'D' => 'Sector',
            'E' => 'Total Días Aus.', 'F' => 'Vacaciones', 'G' => 'Lic. Médica',
            'H' => 'ART', 'I' => 'Maternidad/Pat.', 'J' => 'Otros',
            'K' => 'Tardanzas (cant.)', 'L' => 'Tardanza Total (min)',
        ];
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}2", $label);
        }
        $sheet->getStyle('A2:L2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ]);

        // Datos
        $row = 3;
        foreach ($datos as $f) {
            $aus = $f['ausencias_por_tipo'];
            $otras = array_sum($aus)
                - ($aus['vacaciones'] ?? 0)
                - ($aus['licencia_medica'] ?? 0)
                - ($aus['art'] ?? 0)
                - ($aus['maternidad'] ?? 0)
                - ($aus['paternidad'] ?? 0);

            $sheet->setCellValue("A{$row}", $f['legajo']);
            $sheet->setCellValue("B{$row}", strtoupper($f['apellido']));
            $sheet->setCellValue("C{$row}", $f['nombre']);
            $sheet->setCellValue("D{$row}", $f['sector']);
            $sheet->setCellValue("E{$row}", $f['dias_ausencia']);
            $sheet->setCellValue("F{$row}", $aus['vacaciones'] ?? 0);
            $sheet->setCellValue("G{$row}", ($aus['licencia_medica'] ?? 0) + ($aus['enfermo'] ?? 0));
            $sheet->setCellValue("H{$row}", $aus['art'] ?? 0);
            $sheet->setCellValue("I{$row}", ($aus['maternidad'] ?? 0) + ($aus['paternidad'] ?? 0));
            $sheet->setCellValue("J{$row}", max(0, $otras));
            $sheet->setCellValue("K{$row}", $f['cant_tardanzas']);
            $sheet->setCellValue("L{$row}", $f['min_tardanza_total']);

            $sheet->getStyle("A{$row}:L{$row}")->getBorders()
                ->getAllBorders()->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setARGB('FFE5E7EB');
            $row++;
        }

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'ausentismo_' . $this->anioDesde . '_' . $this->mesDesde . '.xlsx';
        $writer   = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
