<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteHorasObjetivoExport
{
    private static array $meses = [
        '', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre',
    ];

    private const NAVY      = 'FF1E3A5F';
    private const AMBER     = 'FF92400E';
    private const AMBER_BG  = 'FFFFFBEB';
    private const BLUE      = 'FF1E40AF';
    private const BLUE_BG   = 'FFEFF6FF';
    private const WHITE     = 'FFFFFFFF';
    private const GRAY      = 'FFF9FAFB';
    private const BORDER    = 'FFEDEFF2';

    public function __construct(
        private array $datos,
        private int   $mes,
        private int   $anio,
    ) {}

    public function download(string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $mesLabel = self::$meses[$this->mes] . ' ' . $this->anio;

        $this->buildResumen($spreadsheet, $mesLabel);

        foreach ($this->datos['objetivos'] as $obj) {
            if (empty($obj['empleados'])) continue;
            $this->buildObjetivo($spreadsheet, $obj, $mesLabel);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    // ─────────────────────────────────────────────────────────────────
    // Hoja resumen: una fila por objetivo, columnas proy + real
    // ─────────────────────────────────────────────────────────────────

    private function buildResumen(Spreadsheet $spreadsheet, string $mesLabel): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('RESUMEN');

        // Fila 1 — título
        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', 'REPORTE DE HORAS POR OBJETIVO — ' . strtoupper($mesLabel));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['argb' => self::WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        // Fila 2 — grupos PROYECTADO / REAL
        $sheet->setCellValue('A2', '');
        $sheet->setCellValue('B2', '');
        $sheet->mergeCells('C2:G2');
        $sheet->setCellValue('C2', 'PROYECTADO');
        $sheet->mergeCells('H2:K2');
        $sheet->setCellValue('H2', 'REAL (fichadas)');

        $sheet->getStyle('C2:G2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['argb' => self::AMBER]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::AMBER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => 'FFFBBF24']]],
        ]);
        $sheet->getStyle('H2:K2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['argb' => self::BLUE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::BLUE_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => 'FF3B82F6']]],
        ]);

        // Fila 3 — cabecera columnas
        $headers = [
            'A' => 'Objetivo',   'B' => 'Empleados',
            'C' => 'Días',  'D' => 'Diurnas', 'E' => 'Noct.', 'F' => 'Feriado', 'G' => 'Total', 'H' => 'Pagadas',
            'I' => 'Días',  'J' => 'Diurnas', 'K' => 'Noct.', 'L' => 'Feriado', 'M' => 'Total', 'N' => 'Pagadas',
        ];
        $sheet->mergeCells('C2:H2');
        $sheet->mergeCells('I2:N2');

        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}3", $label);
        }

        $sheet->getStyle('A3:N3')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 8, 'color' => ['argb' => self::WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::BORDER]]],
        ]);

        $row      = 4;
        $totalGen = $this->datos['total'];

        foreach ($this->datos['objetivos'] as $i => $obj) {
            $p  = $obj['subtotal']['proy'];
            $r  = $obj['subtotal']['real'];
            $bg = $i % 2 === 0 ? self::WHITE : self::GRAY;

            $sheet->setCellValue("A{$row}", $obj['nombre']);
            $sheet->setCellValue("B{$row}", count($obj['empleados']));
            $sheet->setCellValue("C{$row}", $p['dias']);
            $sheet->setCellValue("D{$row}", $this->hhMM($p['diurnas']));
            $sheet->setCellValue("E{$row}", $this->hhMM($p['nocturnas']));
            $sheet->setCellValue("F{$row}", $this->hhMM($p['feriado']));
            $sheet->setCellValue("G{$row}", $this->hhMM($p['total']));
            $sheet->setCellValue("H{$row}", $this->hhMM($p['pagadas']));
            $sheet->setCellValue("I{$row}", $r['dias']);
            $sheet->setCellValue("J{$row}", $this->hhMM($r['diurnas']));
            $sheet->setCellValue("K{$row}", $this->hhMM($r['nocturnas']));
            $sheet->setCellValue("L{$row}", $this->hhMM($r['feriado']));
            $sheet->setCellValue("M{$row}", $this->hhMM($r['total']));
            $sheet->setCellValue("N{$row}", $this->hhMM($r['pagadas']));

            $sheet->getStyle("A{$row}:N{$row}")->applyFromArray([
                'font'    => ['size' => 9],
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bg]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::BORDER]]],
            ]);
            $sheet->getStyle("B{$row}:N{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("I{$row}")->getBorders()->getLeft()
                ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setARGB('FF3B82F6');

            $row++;
        }

        $p = $totalGen['proy'];
        $r = $totalGen['real'];

        $sheet->setCellValue("A{$row}", 'TOTAL GENERAL');
        $sheet->setCellValue("C{$row}", $p['dias']);
        $sheet->setCellValue("D{$row}", $this->hhMM($p['diurnas']));
        $sheet->setCellValue("E{$row}", $this->hhMM($p['nocturnas']));
        $sheet->setCellValue("F{$row}", $this->hhMM($p['feriado']));
        $sheet->setCellValue("G{$row}", $this->hhMM($p['total']));
        $sheet->setCellValue("H{$row}", $this->hhMM($p['pagadas']));
        $sheet->setCellValue("I{$row}", $r['dias']);
        $sheet->setCellValue("J{$row}", $this->hhMM($r['diurnas']));
        $sheet->setCellValue("K{$row}", $this->hhMM($r['nocturnas']));
        $sheet->setCellValue("L{$row}", $this->hhMM($r['feriado']));
        $sheet->setCellValue("M{$row}", $this->hhMM($r['total']));
        $sheet->setCellValue("N{$row}", $this->hhMM($r['pagadas']));

        $sheet->getStyle("A{$row}:N{$row}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['argb' => self::WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::NAVY]],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::BORDER]]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $sheet->getColumnDimension('A')->setWidth(35);
        $sheet->getColumnDimension('B')->setWidth(10);
        foreach (['C','D','E','F','G','H','I','J','K','L','M','N'] as $col) {
            $sheet->getColumnDimension($col)->setWidth(9);
        }
    }

    // ─────────────────────────────────────────────────────────────────
    // Hoja detalle por objetivo
    // ─────────────────────────────────────────────────────────────────

    private function buildObjetivo(Spreadsheet $spreadsheet, array $obj, string $mesLabel): void
    {
        $title = mb_substr($obj['nombre'], 0, 31);
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle($title);

        // Título
        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', $obj['nombre'] . ' — ' . strtoupper($mesLabel));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 11, 'color' => ['argb' => self::WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(20);

        // Grupos
        $sheet->mergeCells('B2:G2');
        $sheet->setCellValue('B2', 'PROYECTADO');
        $sheet->mergeCells('H2:M2');
        $sheet->setCellValue('H2', 'REAL (fichadas)');

        $sheet->getStyle('B2:G2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['argb' => self::AMBER]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::AMBER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => 'FFFBBF24']]],
        ]);
        $sheet->getStyle('H2:M2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['argb' => self::BLUE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::BLUE_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => 'FF3B82F6']]],
        ]);

        $headers = [
            'A' => 'Empleado',
            'B' => 'Días', 'C' => 'Diurnas', 'D' => 'Noct.', 'E' => 'Feriado', 'F' => 'Total', 'G' => 'Pagadas',
            'H' => 'Días', 'I' => 'Diurnas', 'J' => 'Noct.', 'K' => 'Feriado', 'L' => 'Total', 'M' => 'Pagadas',
        ];
        foreach ($headers as $col => $label) {
            $sheet->setCellValue("{$col}3", $label);
        }
        $sheet->getStyle('A3:M3')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 8, 'color' => ['argb' => self::WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::BORDER]]],
        ]);

        $row = 4;
        foreach ($obj['empleados'] as $i => $emp) {
            $p  = $emp['proy'];
            $r  = $emp['real'];
            $bg = $i % 2 === 0 ? self::WHITE : self::GRAY;

            $sheet->setCellValue("A{$row}", $emp['nombre']);
            $sheet->setCellValue("B{$row}", $p['dias']);
            $sheet->setCellValue("C{$row}", $this->hhMM($p['diurnas']));
            $sheet->setCellValue("D{$row}", $this->hhMM($p['nocturnas']));
            $sheet->setCellValue("E{$row}", $this->hhMM($p['feriado']));
            $sheet->setCellValue("F{$row}", $this->hhMM($p['total']));
            $sheet->setCellValue("G{$row}", $this->hhMM($p['pagadas']));
            $sheet->setCellValue("H{$row}", $r['dias']);
            $sheet->setCellValue("I{$row}", $this->hhMM($r['diurnas']));
            $sheet->setCellValue("J{$row}", $this->hhMM($r['nocturnas']));
            $sheet->setCellValue("K{$row}", $this->hhMM($r['feriado']));
            $sheet->setCellValue("L{$row}", $this->hhMM($r['total']));
            $sheet->setCellValue("M{$row}", $this->hhMM($r['pagadas']));

            $sheet->getStyle("A{$row}:M{$row}")->applyFromArray([
                'font'    => ['size' => 9],
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $bg]],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::BORDER]]],
            ]);
            $sheet->getStyle("B{$row}:M{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("H{$row}")->getBorders()->getLeft()
                ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setARGB('FF3B82F6');

            $row++;
        }

        $p = $obj['subtotal']['proy'];
        $r = $obj['subtotal']['real'];

        $sheet->setCellValue("A{$row}", 'SUBTOTAL');
        $sheet->setCellValue("B{$row}", $p['dias']);
        $sheet->setCellValue("C{$row}", $this->hhMM($p['diurnas']));
        $sheet->setCellValue("D{$row}", $this->hhMM($p['nocturnas']));
        $sheet->setCellValue("E{$row}", $this->hhMM($p['feriado']));
        $sheet->setCellValue("F{$row}", $this->hhMM($p['total']));
        $sheet->setCellValue("G{$row}", $this->hhMM($p['pagadas']));
        $sheet->setCellValue("H{$row}", $r['dias']);
        $sheet->setCellValue("I{$row}", $this->hhMM($r['diurnas']));
        $sheet->setCellValue("J{$row}", $this->hhMM($r['nocturnas']));
        $sheet->setCellValue("K{$row}", $this->hhMM($r['feriado']));
        $sheet->setCellValue("L{$row}", $this->hhMM($r['total']));
        $sheet->setCellValue("M{$row}", $this->hhMM($r['pagadas']));

        $sheet->getStyle("A{$row}:M{$row}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['argb' => self::WHITE]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::NAVY]],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => self::BORDER]]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $sheet->getColumnDimension('A')->setWidth(30);
        foreach (['B','C','D','E','F','G','H','I','J','K','L','M'] as $col) {
            $sheet->getColumnDimension($col)->setWidth(9);
        }
    }

    // ─────────────────────────────────────────────────────────────────

    private function hhMM(float $horas): string
    {
        if ($horas <= 0) return '—';
        $totalMin = (int) round($horas * 60);
        return sprintf('%d:%02d', intdiv($totalMin, 60), $totalMin % 60);
    }
}
