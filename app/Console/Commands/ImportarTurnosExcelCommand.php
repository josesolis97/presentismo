<?php

namespace App\Console\Commands;

use App\Models\Empleado;
use App\Models\Objetivo;
use App\Models\ProgramacionTurno;
use App\Models\Turno;
use Carbon\Carbon;
use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;

class ImportarTurnosExcelCommand extends Command
{
    protected $signature = 'turnos:importar-excel
                            {--dir= : Directorio con los archivos xlsx (default: EXELTURNOS/)}
                            {--archivo= : Importar solo un archivo específico}
                            {--dry-run : Simular sin guardar en base de datos}';

    protected $description = 'Importa programaciones de turno desde archivos Excel del formato BASE.xlsx';

    /** Cache de Turno por "HH:MM|HH:MM" */
    private array $cacheTurnos = [];

    /** Cache de Empleado por legajo */
    private array $cacheEmpleados = [];

    /** Cache de Objetivo por nombre normalizado */
    private array $cacheObjetivos = [];

    public function handle(): int
    {
        $dryRun   = (bool) $this->option('dry-run');
        $dirBase  = rtrim($this->option('dir') ?? base_path('EXELTURNOS'), '/');
        $archivo  = $this->option('archivo');

        if ($dryRun) {
            $this->warn('⚠  MODO DRY-RUN: no se guardan cambios en la base de datos.');
        }

        // Cargar caches
        $this->cargarCaches();

        $archivos = $archivo
            ? ["{$dirBase}/{$archivo}"]
            : glob("{$dirBase}/*.xlsx");

        if (empty($archivos)) {
            $this->error("No se encontraron archivos .xlsx en: {$dirBase}");
            return self::FAILURE;
        }

        $totalCreadas  = 0;
        $totalOmitidas = 0;
        $totalErrores  = 0;

        foreach ($archivos as $ruta) {
            $this->newLine();
            $this->line("📄 Procesando: <fg=cyan>" . basename($ruta) . "</>");
            [$creadas, $omitidas, $errores] = $this->procesarArchivo($ruta, $dryRun);
            $totalCreadas  += $creadas;
            $totalOmitidas += $omitidas;
            $totalErrores  += $errores;
        }

        $this->newLine();
        $this->info("✅ Importación terminada:");
        $this->line("   Programaciones creadas : <fg=green>{$totalCreadas}</>");
        $this->line("   Omitidas (ya existían) : <fg=yellow>{$totalOmitidas}</>");
        $this->line("   Errores / sin match    : <fg=red>{$totalErrores}</>");

        return self::SUCCESS;
    }

    // ─────────────────────────────────────────────────────────────
    // Procesamiento de un archivo
    // ─────────────────────────────────────────────────────────────

    private function procesarArchivo(string $ruta, bool $dryRun): array
    {
        $creadas  = 0;
        $omitidas = 0;
        $errores  = 0;

        try {
            $reader = new XlsxReader();
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($ruta);
        } catch (\Throwable $e) {
            $this->error("   No se pudo leer el archivo: {$e->getMessage()}");
            return [0, 0, 1];
        }

        // Solo la primera hoja
        $sheet = $spreadsheet->getSheet(0);

        // Extraer año y mes del título (ej: "MONITOREO CAS MARZO/2026")
        $titulo = (string) $sheet->getCell('A1')->getValue();
        [$anio, $mes] = $this->extraerPeriodo($titulo);

        if (! $anio || ! $mes) {
            $this->warn("   No se pudo detectar el período en: {$titulo}");
            $spreadsheet->disconnectWorksheets();
            return [0, 0, 1];
        }

        // Extraer nombre del objetivo (quitar " MARZO/2026" del final)
        $nombreObj = $this->extraerNombreObjetivo($titulo);
        $objetivo  = $this->resolverObjetivo($nombreObj);

        if (! $objetivo) {
            $this->warn("   Objetivo no encontrado ni creado: {$nombreObj}");
            $spreadsheet->disconnectWorksheets();
            return [0, 0, 1];
        }

        $this->line("   Objetivo: <fg=green>{$objetivo->nombre}</> | Período: {$mes}/{$anio}");

        $maxRow = $sheet->getHighestRow();
        $maxCol = $sheet->getHighestColumn();

        // Recorremos todas las filas buscando secciones de datos
        $row = 1;
        while ($row <= $maxRow) {
            $celdaA = (string) $sheet->getCell("A{$row}")->getValue();

            // Detectar encabezado de sección: col A = 'Legajo'
            if (strtolower(trim($celdaA)) === 'legajo') {
                // La fila siguiente (row+1) tiene nombres de día, la fila row tiene fechas
                $fechas = $this->leerFechas($sheet, $row, $maxCol, $anio, $mes);

                // Saltar las 2 filas de encabezado
                $row += 2;

                // Leer pares de empleados hasta el siguiente encabezado o fin
                while ($row <= $maxRow) {
                    $legajo = trim((string) $sheet->getCell("A{$row}")->getValue());

                    // Si encontramos otro encabezado, salimos del while interior
                    if (strtolower($legajo) === 'legajo') break;

                    // Si hay legajo, es la fila de entrada del empleado
                    if ($legajo !== '') {
                        $filaEntrada = $row;
                        $filaSalida  = $row + 1;

                        $empleado = $this->resolverEmpleado($legajo);

                        if (! $empleado) {
                            $this->warn("   Empleado no encontrado: legajo {$legajo}");
                            $errores++;
                            $row += 2;
                            continue;
                        }

                        foreach ($fechas as $colLetra => $fecha) {
                            $valEntrada = $sheet->getCell("{$colLetra}{$filaEntrada}")->getValue();
                            $valSalida  = $sheet->getCell("{$colLetra}{$filaSalida}")->getValue();

                            // Ignorar días sin datos
                            if ($valEntrada === null && $valSalida === null) continue;
                            if ($valEntrada === null || $valSalida === null) continue;

                            // Ignorar marcas de ausencia (vac, enf, etc.)
                            if (! is_numeric($valEntrada) || ! is_numeric($valSalida)) continue;

                            $horaEntrada = $this->decimalAHora((float) $valEntrada);
                            $horaSalida  = $this->decimalAHora((float) $valSalida);

                            $turno = $this->resolverTurno($horaEntrada, $horaSalida);

                            if (! $turno) {
                                $this->warn("   Sin turno para {$horaEntrada}→{$horaSalida} (empleado {$legajo}, {$fecha})");
                                $errores++;
                                continue;
                            }

                            // Verificar si ya existe
                            $existe = ProgramacionTurno::where('empleado_id', $empleado->id)
                                ->where('fecha', $fecha)
                                ->where('estado', '!=', 'cancelado')
                                ->exists();

                            if ($existe) {
                                $omitidas++;
                                continue;
                            }

                            if (! $dryRun) {
                                ProgramacionTurno::create([
                                    'empleado_id' => $empleado->id,
                                    'turno_id'    => $turno->id,
                                    'fecha'       => $fecha,
                                    'estado'      => 'programado',
                                    'observacion' => 'Importado desde Excel: ' . basename($ruta),
                                    'user_id'     => null,
                                ]);
                            }
                            $creadas++;
                        }

                        $row += 2;
                    } else {
                        $row++;
                    }
                }
            } else {
                $row++;
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        $this->line("   ✓ Creadas: <fg=green>{$creadas}</>  Omitidas: <fg=yellow>{$omitidas}</>  Errores: <fg=red>{$errores}</>");
        return [$creadas, $omitidas, $errores];
    }

    // ─────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────

    /** Lee las fechas de la fila de encabezado. Retorna [colLetra => 'Y-m-d'] */
    private function leerFechas($sheet, int $headerRow, string $maxCol, int $anio, int $mes): array
    {
        $fechas   = [];
        $maxColIdx = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($maxCol);

        // Las fechas empiezan en la columna C (índice 3)
        for ($colIdx = 3; $colIdx <= $maxColIdx; $colIdx++) {
            $colLetra = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
            $val      = (string) $sheet->getCell("{$colLetra}{$headerRow}")->getValue();

            // Formato "d/m" → ej: "1/3", "15/3"
            if (preg_match('/^(\d{1,2})\/(\d{1,2})$/', trim($val), $m)) {
                $dia = (int) $m[1];
                if ((int) $m[2] === $mes) {
                    try {
                        $fechas[$colLetra] = Carbon::create($anio, $mes, $dia)->toDateString();
                    } catch (\Throwable) {
                        // fecha inválida, ignorar
                    }
                }
            }
        }

        return $fechas;
    }

    /** Convierte decimal Excel a "HH:MM:SS" */
    private function decimalAHora(float $decimal): string
    {
        $totalMinutos = round($decimal * 24 * 60);
        $h = intdiv($totalMinutos, 60) % 24;
        $m = $totalMinutos % 60;
        return sprintf('%02d:%02d:00', $h, $m);
    }

    /** Extrae año y mes del título "... MARZO/2026" */
    private function extraerPeriodo(string $titulo): array
    {
        $meses = [
            'ENERO'=>1,'FEBRERO'=>2,'MARZO'=>3,'ABRIL'=>4,'MAYO'=>5,'JUNIO'=>6,
            'JULIO'=>7,'AGOSTO'=>8,'SEPTIEMBRE'=>9,'OCTUBRE'=>10,'NOVIEMBRE'=>11,'DICIEMBRE'=>12,
        ];

        if (preg_match('/([A-ZÁÉÍÓÚ]+)\/(\d{4})/u', strtoupper($titulo), $m)) {
            $mes  = $meses[$m[1]] ?? null;
            $anio = (int) $m[2];
            return [$anio ?: null, $mes];
        }

        return [null, null];
    }

    /** Extrae el nombre del objetivo quitando " MARZO/2026" */
    private function extraerNombreObjetivo(string $titulo): string
    {
        return trim(preg_replace('/\s+[A-ZÁÉÍÓÚ]+\/\d{4}\s*$/u', '', strtoupper($titulo)));
    }

    /** Busca o crea el Objetivo por nombre */
    private function resolverObjetivo(string $nombre): ?Objetivo
    {
        $key = strtoupper(trim($nombre));

        if (isset($this->cacheObjetivos[$key])) {
            return $this->cacheObjetivos[$key];
        }

        // Buscar por nombre exacto o parcial
        $objetivo = Objetivo::whereRaw('UPPER(nombre) = ?', [$key])->first()
            ?? Objetivo::whereRaw('UPPER(nombre) LIKE ?', ["%{$key}%"])->first();

        if (! $objetivo) {
            // Crear objetivo nuevo
            $objetivo = Objetivo::create(['nombre' => $nombre]);
            $this->line("   <fg=blue>+</> Objetivo creado: {$nombre}");
        }

        $this->cacheObjetivos[$key] = $objetivo;
        return $objetivo;
    }

    /** Busca el Empleado por legajo */
    private function resolverEmpleado(string $legajo): ?Empleado
    {
        $key = strtolower(trim($legajo));

        if (array_key_exists($key, $this->cacheEmpleados)) {
            return $this->cacheEmpleados[$key];
        }

        $empleado = Empleado::where('legajo', $legajo)->first();
        $this->cacheEmpleados[$key] = $empleado;
        return $empleado;
    }

    /** Busca el Turno por hora_entrada y hora_salida */
    private function resolverTurno(string $entrada, string $salida): ?Turno
    {
        $key = "{$entrada}|{$salida}";

        if (array_key_exists($key, $this->cacheTurnos)) {
            return $this->cacheTurnos[$key];
        }

        $turno = Turno::where('hora_entrada', $entrada)
            ->where('hora_salida', $salida)
            ->first();

        $this->cacheTurnos[$key] = $turno;
        return $turno;
    }

    private function cargarCaches(): void
    {
        // Pre-cargar todos los turnos
        foreach (Turno::all() as $t) {
            $key = "{$t->hora_entrada}|{$t->hora_salida}";
            $this->cacheTurnos[$key] = $t;
        }

        // Pre-cargar todos los empleados por legajo
        foreach (Empleado::all(['id', 'legajo']) as $e) {
            $this->cacheEmpleados[strtolower(trim($e->legajo))] = $e;
        }

        // Pre-cargar todos los objetivos
        foreach (Objetivo::all() as $o) {
            $this->cacheObjetivos[strtoupper(trim($o->nombre))] = $o;
        }
    }
}
