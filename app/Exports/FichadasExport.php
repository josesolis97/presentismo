<?php

namespace App\Exports;

use App\Models\Fichada;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FichadasExport
{
    public function download(string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();

        $headings = $this->headings();
        $lastCol  = chr(64 + count($headings)); // 'L' for 12 columns

        // Write headings
        foreach ($headings as $i => $heading) {
            $sheet->setCellValue(chr(65 + $i) . '1', $heading);
        }

        // Style headings
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF1E40AF']],
            'alignment' => ['horizontal' => 'center'],
        ]);

        // Write data rows
        $fichadas = Fichada::query()
            ->where('estado_registro', 'activo')
            ->with(['empleado.sector', 'empleado.cargo'])
            ->orderBy('fecha', 'desc')
            ->orderBy('empleado_id')
            ->get();

        $row = 2;
        foreach ($fichadas as $fichada) {
            foreach ($this->map($fichada) as $i => $value) {
                $sheet->setCellValue(chr(65 + $i) . $row, $value);
            }
            $row++;
        }

        // Autosize columns
        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function headings(): array
    {
        return [
            'Fecha',
            'Legajo',
            'Apellido',
            'Nombre',
            'Sector',
            'Cargo',
            'Estado',
            'Hora Entrada',
            'Hora Salida',
            'Min. Tardanza',
            'Justificado',
            'Observación',
        ];
    }

    private function map(Fichada $fichada): array
    {
        return [
            $fichada->fecha?->format('d/m/Y'),
            $fichada->empleado?->legajo,
            strtoupper($fichada->empleado?->apellido ?? ''),
            $fichada->empleado?->nombre,
            $fichada->empleado?->sector?->nombre,
            $fichada->empleado?->cargo?->nombre,
            $fichada->estado?->getLabel() ?? $fichada->estado,
            $fichada->hora_entrada,
            $fichada->hora_salida,
            $fichada->minutos_tardanza,
            $fichada->justificado ? 'Sí' : 'No',
            $fichada->observacion,
        ];
    }
}
