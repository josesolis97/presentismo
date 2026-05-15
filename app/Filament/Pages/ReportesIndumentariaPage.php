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
                'condicion'    => $i->condicion->getLabel(),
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
                'condicion'     => $e->indumentaria->condicion->getLabel(),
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
                'condicion'     => $e->indumentaria->condicion->getLabel(),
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

    // ── REPORTE POR ARTÍCULO (agrupado sin talle) ────────────────────

    public function getDatosPorArticulo(): array
    {
        // Agrupar por nombre (sin talle)
        $articulos = Indumentaria::selectRaw('nombre, categoria, condicion')
            ->groupBy('nombre', 'categoria', 'condicion')
            ->orderBy('nombre')
            ->get()
            ->map(function ($grupo) {
                $nombre = $grupo->nombre;
                $categoria = $grupo->categoria->getLabel();
                $condicion = $grupo->condicion->getLabel();

                // Stock por talle
                $talles = Indumentaria::where('nombre', $nombre)
                    ->orderBy('talla')
                    ->get()
                    ->map(fn ($i) => [
                        'id'           => $i->id,
                        'talla'        => $i->talla ?? 'Único',
                        'condicion'    => $i->condicion->getLabel(),
                        'stock_actual' => $i->stock_actual,
                        'stock_minimo' => $i->stock_minimo,
                    ])
                    ->toArray();

                // Totales
                $stockTotal = collect($talles)->sum('stock_actual');
                $stockMinimoTotal = collect($talles)->sum('stock_minimo');

                // Entregas de todas las variantes de este artículo
                $entregasTotales = EntregaIndumentaria::whereHas('indumentaria', fn ($q) => $q->where('nombre', $nombre))->count();
                $pendientes = EntregaIndumentaria::whereHas('indumentaria', fn ($q) => $q->where('nombre', $nombre))
                    ->where('estado', EstadoEntregaIndumentaria::PendienteDevolucion->value)
                    ->sum('cantidad');
                $devueltos = EntregaIndumentaria::whereHas('indumentaria', fn ($q) => $q->where('nombre', $nombre))
                    ->where('estado', EstadoEntregaIndumentaria::Devuelto->value)
                    ->sum('cantidad');
                $definitivos = EntregaIndumentaria::whereHas('indumentaria', fn ($q) => $q->where('nombre', $nombre))
                    ->where('estado', EstadoEntregaIndumentaria::Definitivo->value)
                    ->sum('cantidad');

                return [
                    'nombre'           => $nombre,
                    'categoria'        => $categoria,
                    'condicion'        => $condicion,
                    'talles'           => $talles,
                    'stock_total'      => $stockTotal,
                    'stock_minimo'     => $stockMinimoTotal,
                    'critico'          => $stockTotal <= $stockMinimoTotal,
                    'entregas_totales' => $entregasTotales,
                    'pendientes'       => $pendientes,
                    'devueltos'        => $devueltos,
                    'definitivos'      => $definitivos,
                    'en_circulacion'   => $pendientes,
                ];
            })
            ->toArray();

        return $articulos;
    }

    // ── HISTORIAL POR EMPLEADO ───────────────────────────────────────

    public function getDatosHistorial(): array
    {
        $desde = $this->fechaDesde ?: '2000-01-01';
        $hasta = $this->fechaHasta ?: now()->format('Y-m-d');

        $query = EntregaIndumentaria::with(['indumentaria', 'entregadoPor', 'devoluciones.recibidoPor', 'empleado'])
            ->whereBetween('fecha_entrega', [$desde, $hasta]);

        if ($this->empleadoId) {
            $query->where('empleado_id', $this->empleadoId);
        }

        return $query->orderBy('fecha_entrega', 'desc')
            ->get()
            ->map(fn ($e) => [
                'empleado'       => strtoupper($e->empleado->apellido) . ', ' . $e->empleado->nombre . ' (Leg. ' . $e->empleado->legajo . ')',
                'articulo'       => $e->indumentaria->nombre,
                'condicion'      => $e->indumentaria->condicion->getLabel(),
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

    // ── EXCEL POR ARTÍCULO ───────────────────────────────────────────

    public function exportarPorArticuloExcel(): StreamedResponse
    {
        $datos = $this->getDatosPorArticulo();

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet()->setTitle('Por Artículo');

        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', 'REPORTE POR ARTÍCULO — ' . now()->format('d/m/Y'));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        $headers = ['A' => 'Artículo', 'B' => 'Categoría', 'C' => 'Condición',
                    'D' => 'Stock Total',
                    'E' => 'En Circulación', 'F' => 'Devueltos', 'G' => 'Definitivos',
                    'H' => 'Total Entregas', 'I' => 'Stock Mínimo', 'J' => 'Estado'];
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}2", $label);
        }
        $sheet->getStyle('A2:J2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ]);

        $row = 3;
        foreach ($datos as $d) {
            $sheet->setCellValue("A{$row}", $d['nombre']);
            $sheet->setCellValue("B{$row}", $d['categoria']);
            $sheet->setCellValue("C{$row}", $d['condicion']);
            $sheet->setCellValue("D{$row}", $d['stock_total']);
            $sheet->setCellValue("E{$row}", $d['pendientes']);
            $sheet->setCellValue("F{$row}", $d['devueltos']);
            $sheet->setCellValue("G{$row}", $d['definitivos']);
            $sheet->setCellValue("H{$row}", $d['entregas_totales']);
            $sheet->setCellValue("I{$row}", $d['stock_minimo']);
            $sheet->setCellValue("J{$row}", $d['critico'] ? 'STOCK BAJO' : 'OK');

            $bgColor = $d['critico'] ? 'FFFEF2F2' : 'FFFFFFFF';
            $sheet->getStyle("A{$row}:J{$row}")->applyFromArray([
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bgColor]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE5E7EB']]],
            ]);
            $row++;
        }

        // Hoja 2: desglose por talle
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Desglose Talles');

        $sheet2->mergeCells('A1:D1');
        $sheet2->setCellValue('A1', 'DESGLOSE POR TALLE — ' . now()->format('d/m/Y'));
        $sheet2->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet2->getRowDimension(1)->setRowHeight(22);

        $headers2 = ['A' => 'Artículo', 'B' => 'Condición', 'C' => 'Talla', 'D' => 'Stock Actual', 'E' => 'Stock Mínimo'];
        foreach ($headers2 as $col => $label) {
            $sheet2->setCellValue("{$col}2", $label);
        }
        $sheet2->getStyle('A2:E2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ]);

        $row2 = 3;
        foreach ($datos as $d) {
            foreach ($d['talles'] as $t) {
                $sheet2->setCellValue("A{$row2}", $d['nombre']);
                $sheet2->setCellValue("B{$row2}", $t['condicion']);
                $sheet2->setCellValue("C{$row2}", $t['talla']);
                $sheet2->setCellValue("D{$row2}", $t['stock_actual']);
                $sheet2->setCellValue("E{$row2}", $t['stock_minimo']);
                $sheet2->getStyle("A{$row2}:E{$row2}")->getBorders()
                    ->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFE5E7EB');
                $row2++;
            }
        }

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        foreach (range('A', 'E') as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'reporte_articulos_' . now()->format('Y-m-d') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // ── EXCEL STOCK ──────────────────────────────────────────────────

    public function exportarStockExcel(): StreamedResponse
    {
        $datos = $this->getDatosStock();

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet()->setTitle('Stock Indumentaria');

        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', 'STOCK DE INDUMENTARIA — ' . now()->format('d/m/Y'));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        $headers = ['A' => 'Artículo', 'B' => 'Categoría', 'C' => 'Condición', 'D' => 'Talla', 'E' => 'Stock Actual',
                    'F' => 'Stock Mínimo', 'G' => 'Total Entregas', 'H' => 'Pendientes Dev.', 'I' => 'Estado'];
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}2", $label);
        }
        $sheet->getStyle('A2:I2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ]);

        $row = 3;
        foreach ($datos as $d) {
            $sheet->setCellValue("A{$row}", $d['nombre']);
            $sheet->setCellValue("B{$row}", $d['categoria']);
            $sheet->setCellValue("C{$row}", $d['condicion']);
            $sheet->setCellValue("D{$row}", $d['talla']);
            $sheet->setCellValue("E{$row}", $d['stock_actual']);
            $sheet->setCellValue("F{$row}", $d['stock_minimo']);
            $sheet->setCellValue("G{$row}", $d['entregas_totales']);
            $sheet->setCellValue("H{$row}", $d['pendientes']);
            $sheet->setCellValue("I{$row}", $d['critico'] ? 'STOCK BAJO' : 'OK');

            $bgColor = $d['critico'] ? 'FFFEF2F2' : 'FFFFFFFF';
            $sheet->getStyle("A{$row}:I{$row}")->applyFromArray([
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bgColor]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE5E7EB']]],
            ]);
            $row++;
        }

        foreach (range('A', 'I') as $col) {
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

        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', "ENTREGAS DE INDUMENTARIA — {$desde} al {$hasta}");
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        $headers = ['A' => 'Legajo', 'B' => 'Empleado', 'C' => 'Artículo', 'D' => 'Condición', 'E' => 'Talla',
                    'F' => 'Cantidad', 'G' => 'Fecha Entrega', 'H' => 'Con Dev.',
                    'I' => 'Vto. Dev.', 'J' => 'Estado', 'K' => 'Entregó'];
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}2", $label);
        }
        $sheet->getStyle('A2:K2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ]);

        $row = 3;
        foreach ($datos as $d) {
            $sheet->setCellValue("A{$row}", $d['legajo']);
            $sheet->setCellValue("B{$row}", $d['empleado']);
            $sheet->setCellValue("C{$row}", $d['articulo']);
            $sheet->setCellValue("D{$row}", $d['condicion']);
            $sheet->setCellValue("E{$row}", $d['talla']);
            $sheet->setCellValue("F{$row}", $d['cantidad']);
            $sheet->setCellValue("G{$row}", $d['fecha_entrega']);
            $sheet->setCellValue("H{$row}", $d['con_devolucion']);
            $sheet->setCellValue("I{$row}", $d['vto_devolucion']);
            $sheet->setCellValue("J{$row}", $d['estado']);
            $sheet->setCellValue("K{$row}", $d['entregado_por']);

            $sheet->getStyle("A{$row}:K{$row}")->getBorders()
                ->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFE5E7EB');
            $row++;
        }

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'entregas_indumentaria_' . now()->format('Y-m-d') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // ── EXCEL HISTORIAL EMPLEADO ─────────────────────────────────────

    public function exportarHistorialExcel(): StreamedResponse
    {
        $historial = $this->getDatosHistorial();

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet()->setTitle('Historial');

        $empleado = Empleado::find($this->empleadoId);
        $nombreEmpleado = $empleado
            ? strtoupper($empleado->apellido) . ', ' . $empleado->nombre . ' (Leg. ' . $empleado->legajo . ')'
            : 'Empleado';

        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', "HISTORIAL DE INDUMENTARIA — {$nombreEmpleado} — " . now()->format('d/m/Y'));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        $headers = ['A' => 'Artículo', 'B' => 'Condición', 'C' => 'Talla', 'D' => 'Cantidad', 'E' => 'Fecha Entrega',
                    'F' => 'Con Dev.', 'G' => 'Estado', 'H' => 'Devoluciones', 'I' => 'Entregó'];
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}2", $label);
        }
        $sheet->getStyle('A2:I2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ]);

        $row = 3;
        foreach ($historial as $h) {
            $devoluciones = collect($h['devoluciones'])->map(fn ($d) =>
                "{$d['fecha']} · {$d['cantidad']} u. · {$d['recibido']}" . ($d['obs'] ? " — {$d['obs']}" : '')
            )->implode("\n");

            $sheet->setCellValue("A{$row}", $h['articulo']);
            $sheet->setCellValue("B{$row}", $h['condicion']);
            $sheet->setCellValue("C{$row}", $h['talla']);
            $sheet->setCellValue("D{$row}", $h['cantidad']);
            $sheet->setCellValue("E{$row}", $h['fecha_entrega']);
            $sheet->setCellValue("F{$row}", $h['con_devolucion']);
            $sheet->setCellValue("G{$row}", $h['estado']);
            $sheet->setCellValue("H{$row}", $devoluciones ?: '—');
            $sheet->setCellValue("I{$row}", $h['entregado_por']);

            $sheet->getStyle("A{$row}:I{$row}")->getBorders()
                ->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setARGB('FFE5E7EB');
            $row++;
        }

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'historial_indumentaria_' . ($empleado->legajo ?? 'empleado') . '_' . now()->format('Y-m-d') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // ── EXCEL PENDIENTES ─────────────────────────────────────────────

    public function exportarPendientesExcel(): StreamedResponse
    {
        $datos = $this->getDatosPendientes();

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet()->setTitle('Pendientes');

        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', 'PENDIENTES DE DEVOLUCIÓN — ' . now()->format('d/m/Y'));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFDC2626']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        $headers = ['A' => 'Legajo', 'B' => 'Empleado', 'C' => 'Sector', 'D' => 'Artículo',
                    'E' => 'Condición', 'F' => 'Talla', 'G' => 'Cantidad', 'H' => 'Fecha Entrega', 'I' => 'Vto. Devolución'];
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}2", $label);
        }
        $sheet->getStyle('A2:I2')->applyFromArray([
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
            $sheet->setCellValue("E{$row}", $d['condicion']);
            $sheet->setCellValue("F{$row}", $d['talla']);
            $sheet->setCellValue("G{$row}", $d['cantidad']);
            $sheet->setCellValue("H{$row}", $d['fecha_entrega']);
            $sheet->setCellValue("I{$row}", $d['vto_devolucion']);

            $bgColor = $d['vencida'] ? 'FFFEF2F2' : 'FFFFFFFF';
            $sheet->getStyle("A{$row}:I{$row}")->applyFromArray([
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bgColor]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE5E7EB']]],
            ]);
            $row++;
        }

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'pendientes_devolucion_' . now()->format('Y-m-d') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
