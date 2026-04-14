<?php

namespace App\Filament\Pages;

use App\Models\ElementoObjetivo;
use App\Models\Objetivo;
use Filament\Pages\Page;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportesElementosObjetivoPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-archive-box';
    protected static string|\UnitEnum|null   $navigationGroup = 'Configuración';
    protected static ?int                    $navigationSort  = 5;
    protected static ?string                 $title           = 'Elementos por Objetivo';
    protected string                         $view            = 'filament.pages.reportes-elementos-objetivo';

    public string $tab = 'por_objetivo';

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    // ── POR OBJETIVO ─────────────────────────────────────────────────

    public function getDatosPorObjetivo(): array
    {
        return Objetivo::with('elementos')
            ->has('elementos')
            ->orderBy('nombre')
            ->get()
            ->map(fn ($obj) => [
                'id'               => $obj->id,
                'objetivo'         => $obj->nombre,
                'codigo'           => $obj->codigoObjetivo ?? '—',
                'empresa'          => $obj->empresa ?? '—',
                'elementos'        => $obj->elementos
                    ->sortBy('nombre')
                    ->map(fn ($e) => [
                        'nombre'       => $e->nombre,
                        'descripcion'  => $e->descripcion ?? '—',
                        'cantidad'     => $e->cantidad,
                        'observaciones'=> $e->observaciones ?? '',
                    ])->values()->toArray(),
                'total_elementos'  => $obj->elementos->sum('cantidad'),
                'tipos_elementos'  => $obj->elementos->count(),
            ])
            ->toArray();
    }

    // ── TOTAL GLOBAL ─────────────────────────────────────────────────

    public function getDatosTotalesGlobales(): array
    {
        return ElementoObjetivo::with('objetivo')
            ->get()
            ->groupBy('nombre')
            ->map(fn ($grupo, $nombre) => [
                'nombre'     => $nombre,
                'cantidad_total' => $grupo->sum('cantidad'),
                'objetivos'  => $grupo->count(),
                'detalle'    => $grupo->map(fn ($e) => [
                    'objetivo'  => $e->objetivo->nombre ?? '—',
                    'cantidad'  => $e->cantidad,
                ])->sortBy('objetivo')->values()->toArray(),
            ])
            ->sortByDesc('cantidad_total')
            ->values()
            ->toArray();
    }

    // ── EXCEL ─────────────────────────────────────────────────────────

    public function exportarExcel(): StreamedResponse
    {
        $porObjetivo = $this->getDatosPorObjetivo();
        $globales    = $this->getDatosTotalesGlobales();

        $spreadsheet = new Spreadsheet();

        // ── Hoja 1: Por Objetivo ─────────────────────────────────────
        $sheet1 = $spreadsheet->getActiveSheet()->setTitle('Por Objetivo');

        $sheet1->mergeCells('A1:E1');
        $sheet1->setCellValue('A1', 'ELEMENTOS POR OBJETIVO — ' . now()->format('d/m/Y'));
        $sheet1->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet1->getRowDimension(1)->setRowHeight(22);

        $headers = ['A' => 'Objetivo', 'B' => 'Elemento', 'C' => 'Descripción', 'D' => 'Cantidad', 'E' => 'Observaciones'];
        foreach ($headers as $col => $label) {
            $sheet1->setCellValue("{$col}2", $label);
        }
        $sheet1->getStyle('A2:E2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ]);

        $row  = 3;
        $even = false;
        foreach ($porObjetivo as $obj) {
            $firstRow = $row;
            foreach ($obj['elementos'] as $el) {
                $sheet1->setCellValue("A{$row}", $obj['objetivo']);
                $sheet1->setCellValue("B{$row}", $el['nombre']);
                $sheet1->setCellValue("C{$row}", $el['descripcion']);
                $sheet1->setCellValue("D{$row}", $el['cantidad']);
                $sheet1->setCellValue("E{$row}", $el['observaciones']);

                $bg = $even ? 'FFF8FAFF' : 'FFFFFFFF';
                $sheet1->getStyle("A{$row}:E{$row}")->applyFromArray([
                    'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bg]],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE5E7EB']]],
                ]);
                $row++;
            }

            if (count($obj['elementos']) > 1) {
                $sheet1->mergeCells("A{$firstRow}:A" . ($row - 1));
                $sheet1->getStyle("A{$firstRow}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);
            }

            // Subtotal row
            $sheet1->mergeCells("A{$row}:C{$row}");
            $sheet1->setCellValue("A{$row}", 'TOTAL — ' . $obj['objetivo']);
            $sheet1->setCellValue("D{$row}", $obj['total_elementos']);
            $sheet1->getStyle("A{$row}:E{$row}")->applyFromArray([
                'font'    => ['bold' => true, 'color' => ['argb' => 'FF1E3A5F']],
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
            ]);
            $row++;
            $even = ! $even;
        }

        foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
            $sheet1->getColumnDimension($col)->setAutoSize(true);
        }

        // ── Hoja 2: Total Global ──────────────────────────────────────
        $sheet2 = $spreadsheet->createSheet()->setTitle('Total Global');

        $sheet2->mergeCells('A1:C1');
        $sheet2->setCellValue('A1', 'TOTAL GLOBAL DE ELEMENTOS — ' . now()->format('d/m/Y'));
        $sheet2->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet2->getRowDimension(1)->setRowHeight(22);

        $h2 = ['A' => 'Elemento', 'B' => 'Cantidad Total', 'C' => 'En cuántos objetivos'];
        foreach ($h2 as $col => $label) {
            $sheet2->setCellValue("{$col}2", $label);
        }
        $sheet2->getStyle('A2:C2')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1F2937']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE0F2FE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]],
        ]);

        $row = 3;
        foreach ($globales as $g) {
            $sheet2->setCellValue("A{$row}", $g['nombre']);
            $sheet2->setCellValue("B{$row}", $g['cantidad_total']);
            $sheet2->setCellValue("C{$row}", $g['objetivos']);
            $sheet2->getStyle("A{$row}:C{$row}")->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFE5E7EB']]],
            ]);
            $row++;
        }

        // Grand total
        $totalUnidades  = collect($globales)->sum('cantidad_total');
        $totalTipos     = count($globales);
        $sheet2->mergeCells("A{$row}:A{$row}");
        $sheet2->setCellValue("A{$row}", 'TOTAL GENERAL');
        $sheet2->setCellValue("B{$row}", $totalUnidades);
        $sheet2->setCellValue("C{$row}", $totalTipos . ' tipos');
        $sheet2->getStyle("A{$row}:C{$row}")->applyFromArray([
            'font'    => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1E3A5F']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF1E3A5F']]],
        ]);

        foreach (['A', 'B', 'C'] as $col) {
            $sheet2->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'elementos_objetivos_' . now()->format('Y-m-d') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
