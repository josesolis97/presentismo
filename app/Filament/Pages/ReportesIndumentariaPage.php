<?php

namespace App\Filament\Pages;

use App\Enums\EstadoEntregaIndumentaria;
use App\Models\Empleado;
use App\Models\EntregaIndumentaria;
use App\Models\Indumentaria;
use Carbon\Carbon;
use Filament\Pages\Page;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportesIndumentariaPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-document-chart-bar';
    protected static string|\UnitEnum|null   $navigationGroup = 'Indumentaria';
    protected static ?int                    $navigationSort  = 3;
    protected static ?string                 $title           = 'Reportes de Indumentaria';
    protected string                         $view            = 'filament.pages.reportes-indumentaria';

    public string $tab        = 'stock';
    public string $fechaDesde = '';
    public string $fechaHasta = '';
    public string $empleadoId = '';

    public function mount(): void
    {
        $this->fechaDesde = now()->startOfMonth()->format('Y-m-d');
        $this->fechaHasta = now()->format('Y-m-d');
    }

    public function getEmpleados(): array
    {
        return Empleado::orderBy('apellido')
            ->orderBy('nombre')
            ->get()
            ->mapWithKeys(fn ($e) => [$e->id => strtoupper($e->apellido) . ', ' . $e->nombre . ' (Leg. ' . $e->legajo . ')'])
            ->toArray();
    }

    // ── STOCK ────────────────────────────────────────────────────────

    public function getDatosStock(): array
    {
        return Indumentaria::orderBy('nombre')
            ->get()
            ->map(fn ($i) => [
                'id'           => $i->id,
                'nombre'       => $i->nombre,
                'categoria'    => $i->categoria->getLabel(),
                'talla'        => $i->talla ?? '—',
                'stock_actual' => $i->stock_actual,
                'stock_minimo' => $i->stock_minimo,
                'activo'       => $i->activo,
                'critico'      => $i->stock_actual <= $i->stock_minimo,
                'entregas_totales' => $i->entregas()->count(),
                'pendientes'   => $i->entregas()->where('estado', EstadoEntregaIndumentaria::PendienteDevolucion->value)->count(),
            ])
            ->toArray();
    }

    // ── ENTREGAS POR PERÍODO ─────────────────────────────────────────

    public function getDatosEntregas(): array
    {
        $desde = $this->fechaDesde ?: now()->startOfMonth()->format('Y-m-d');
        $hasta = $this->fechaHasta ?: now()->format('Y-m-d');

        return EntregaIndumentaria::with(['empleado', 'indumentaria', 'entregadoPor'])
            ->whereBetween('fecha_entrega', [$desde, $hasta])
            ->when($this->empleadoId, fn ($q) => $q->where('empleado_id', $this->empleadoId))
            ->orderBy('fecha_entrega', 'desc')
            ->get()
            ->map(fn ($e) => [
                'empleado'      => strtoupper($e->empleado->apellido) . ', ' . $e->empleado->nombre,
                'legajo'        => $e->empleado->legajo,
                'articulo'      => $e->indumentaria->nombre,
                'talla'         => $e->indumentaria->talla ?? '—',
                'cantidad'      => $e->cantidad,
                'fecha_entrega' => $e->fecha_entrega->format('d/m/Y'),
                'con_devolucion'=> $e->con_devolucion ? 'Sí' : 'No',
                'vto_devolucion'=> $e->fecha_devolucion_esperada?->format('d/m/Y') ?? '—',
                'estado'        => $e->estado->getLabel(),
                'estado_raw'    => $e->estado->value,
                'entregado_por' => $e->entregadoPor?->name ?? '—',
                'empleado_id'   => $e->empleado_id,
            ])
            ->toArray();
    }

    // ── PENDIENTES DE DEVOLUCIÓN ─────────────────────────────────────

    public function getDatosPendientes(): array
    {
        return EntregaIndumentaria::with(['empleado.sector', 'indumentaria'])
            ->where('estado', EstadoEntregaIndumentaria::PendienteDevolucion->value)
            ->when($this->empleadoId, fn ($q) => $q->where('empleado_id', $this->empleadoId))
            ->orderBy('fecha_devolucion_esperada')
            ->get()
            ->map(fn ($e) => [
                'empleado'      => strtoupper($e->empleado->apellido) . ', ' . $e->empleado->nombre,
                'legajo'        => $e->empleado->legajo,
                'sector'        => $e->empleado->sector?->nombre ?? '—',
                'articulo'      => $e->indumentaria->nombre,
                'talla'         => $e->indumentaria->talla ?? '—',
                'cantidad'      => $e->cantidad,
                'fecha_entrega' => $e->fecha_entrega->format('d/m/Y'),
                'vto_devolucion'=> $e->fecha_devolucion_esperada?->format('d/m/Y') ?? '—',
                'vencida'       => $e->fecha_devolucion_esperada && $e->fecha_devolucion_esperada->isPast(),
                'dias_vencida'  => $e->fecha_devolucion_esperada?->isPast()
                    ? (int) $e->fecha_devolucion_esperada->diffInDays(now())
                    : 0,
                'empleado_id'   => $e->empleado_id,
            ])
            ->toArray();
    }

    // ── HISTORIAL POR EMPLEADO ───────────────────────────────────────

    public function getDatosHistorial(): array
    {
        if (! $this->empleadoId) {
            return [];
        }

        $desde = $this->fechaDesde ?: '2000-01-01';
        $hasta = $this->fechaHasta ?: now()->format('Y-m-d');

        return EntregaIndumentaria::with(['indumentaria', 'entregadoPor', 'devoluciones.recibidoPor'])
            ->where('empleado_id', $this->empleadoId)
            ->whereBetween('fecha_entrega', [$desde, $hasta])
            ->orderBy('fecha_entrega', 'desc')
            ->get()
            ->map(fn ($e) => [
                'articulo'       => $e->indumentaria->nombre,
                'talla'          => $e->indumentaria->talla ?? '—',
                'cantidad'       => $e->cantidad,
                'fecha_entrega'  => $e->fecha_entrega->format('d/m/Y'),
                'con_devolucion' => $e->con_devolucion ? 'Sí' : 'No',
                'vto_devolucion' => $e->fecha_devolucion_esperada?->format('d/m/Y') ?? '—',
                'estado'         => $e->estado->getLabel(),
                'estado_raw'     => $e->estado->value,
                'entregado_por'  => $e->entregadoPor?->name ?? '—',
                'devoluciones'   => $e->devoluciones->map(fn ($d) => [
                    'fecha'      => $d->fecha_devolucion->format('d/m/Y'),
                    'cantidad'   => $d->cantidad,
                    'recibido'   => $d->recibidoPor?->name ?? '—',
                    'obs'        => $d->observaciones,
                ])->toArray(),
            ])
            ->toArray();
    }

    // ── EXCEL STOCK ──────────────────────────────────────────────────

    public function exportarStockExcel(): StreamedResponse
    {
        $datos = $this->getDatosStock();

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet()->setTitle('Stock Indumentaria');

        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', 'STOCK DE INDUMENTARIA — ' . now()->format('d/m/Y'));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        $headers = ['A' => 'Artículo', 'B' => 'Categoría', 'C' => 'Talla', 'D' => 'Stock Actual',
                    'E' => 'Stock Mínimo', 'F' => 'Total Entregas', 'G' => 'Pendientes Dev.', 'H' => 'Estado'];
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}2", $label);
        }
        $sheet->getStyle('A2:H2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ]);

        $row = 3;
        foreach ($datos as $d) {
            $sheet->setCellValue("A{$row}", $d['nombre']);
            $sheet->setCellValue("B{$row}", $d['categoria']);
            $sheet->setCellValue("C{$row}", $d['talla']);
            $sheet->setCellValue("D{$row}", $d['stock_actual']);
            $sheet->setCellValue("E{$row}", $d['stock_minimo']);
            $sheet->setCellValue("F{$row}", $d['entregas_totales']);
            $sheet->setCellValue("G{$row}", $d['pendientes']);
            $sheet->setCellValue("H{$row}", $d['critico'] ? 'STOCK BAJO' : 'OK');

            $bgColor = $d['critico'] ? 'FFFEF2F2' : 'FFFFFFFF';
            $sheet->getStyle("A{$row}:H{$row}")->applyFromArray([
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bgColor]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE5E7EB']]],
            ]);
            $row++;
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'stock_indumentaria_' . now()->format('Y-m-d') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // ── EXCEL ENTREGAS ───────────────────────────────────────────────

    public function exportarEntregasExcel(): StreamedResponse
    {
        $datos = $this->getDatosEntregas();
        $desde = Carbon::parse($this->fechaDesde)->format('d/m/Y');
        $hasta = Carbon::parse($this->fechaHasta)->format('d/m/Y');

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet()->setTitle('Entregas');

        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue('A1', "ENTREGAS DE INDUMENTARIA — {$desde} al {$hasta}");
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        $headers = ['A' => 'Legajo', 'B' => 'Empleado', 'C' => 'Artículo', 'D' => 'Talla',
                    'E' => 'Cantidad', 'F' => 'Fecha Entrega', 'G' => 'Con Dev.',
                    'H' => 'Vto. Dev.', 'I' => 'Estado', 'J' => 'Entregó'];
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}2", $label);
        }
        $sheet->getStyle('A2:J2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ]);

        $row = 3;
        foreach ($datos as $d) {
            $sheet->setCellValue("A{$row}", $d['legajo']);
            $sheet->setCellValue("B{$row}", $d['empleado']);
            $sheet->setCellValue("C{$row}", $d['articulo']);
            $sheet->setCellValue("D{$row}", $d['talla']);
            $sheet->setCellValue("E{$row}", $d['cantidad']);
            $sheet->setCellValue("F{$row}", $d['fecha_entrega']);
            $sheet->setCellValue("G{$row}", $d['con_devolucion']);
            $sheet->setCellValue("H{$row}", $d['vto_devolucion']);
            $sheet->setCellValue("I{$row}", $d['estado']);
            $sheet->setCellValue("J{$row}", $d['entregado_por']);

            $sheet->getStyle("A{$row}:J{$row}")->getBorders()
                ->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFE5E7EB');
            $row++;
        }

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'entregas_indumentaria_' . now()->format('Y-m-d') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // ── EXCEL PENDIENTES ─────────────────────────────────────────────

    public function exportarPendientesExcel(): StreamedResponse
    {
        $datos = $this->getDatosPendientes();

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet()->setTitle('Pendientes');

        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', 'PENDIENTES DE DEVOLUCIÓN — ' . now()->format('d/m/Y'));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFDC2626']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        $headers = ['A' => 'Legajo', 'B' => 'Empleado', 'C' => 'Sector', 'D' => 'Artículo',
                    'E' => 'Talla', 'F' => 'Cantidad', 'G' => 'Fecha Entrega', 'H' => 'Vto. Devolución'];
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}2", $label);
        }
        $sheet->getStyle('A2:H2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFFEE2E2']],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFFCA5A5']]],
        ]);

        $row = 3;
        foreach ($datos as $d) {
            $sheet->setCellValue("A{$row}", $d['legajo']);
            $sheet->setCellValue("B{$row}", $d['empleado']);
            $sheet->setCellValue("C{$row}", $d['sector']);
            $sheet->setCellValue("D{$row}", $d['articulo']);
            $sheet->setCellValue("E{$row}", $d['talla']);
            $sheet->setCellValue("F{$row}", $d['cantidad']);
            $sheet->setCellValue("G{$row}", $d['fecha_entrega']);
            $sheet->setCellValue("H{$row}", $d['vto_devolucion']);

            $bgColor = $d['vencida'] ? 'FFFEF2F2' : 'FFFFFFFF';
            $sheet->getStyle("A{$row}:H{$row}")->applyFromArray([
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bgColor]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE5E7EB']]],
            ]);
            $row++;
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'pendientes_devolucion_' . now()->format('Y-m-d') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
