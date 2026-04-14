<?php

namespace App\Imports;

use App\Enums\EstadoCivil;
use App\Enums\ModalidadContratacion;
use App\Enums\Sexo;
use App\Enums\TipoCuenta;
use App\Models\Cargo;
use App\Models\Empleado;
use App\Models\Objetivo;
use App\Models\Sector;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class PersonalImport
{
    /** Filas importadas con éxito */
    public int $importados = 0;

    /** Filas actualizadas */
    public int $actualizados = 0;

    /** Errores por fila */
    public array $errores = [];

    /**
     * Importa desde la ruta absoluta del archivo.
     */
    public function import(string $ruta): void
    {
        $spreadsheet = IOFactory::load($ruta);
        $sheet       = $spreadsheet->getActiveSheet();
        $filas       = $sheet->toArray(null, true, true, false);

        // Saltar encabezado (fila 0)
        foreach ($filas as $idx => $fila) {
            if ($idx === 0) continue;
            if (empty(array_filter($fila))) continue;  // fila completamente vacía

            try {
                $this->procesarFila($fila, $idx + 1);
            } catch (\Throwable $e) {
                $legajo = $fila[0] ?? "fila " . ($idx + 1);
                $this->errores[] = "Legajo {$legajo}: " . $e->getMessage();
            }
        }
    }

    private function procesarFila(array $r, int $numFila): void
    {
        // Columnas (0-based):
        // 0=Legajo, 1=Apellido, 2=Nombre, 3=Calle, 4=Número, 5=Piso, 6=Depto
        // 7=EntreCalle, 8=yCalle, 9=Barrio, 10=Localidad, 11=Partido, 12=Provincia, 13=CodPostal
        // 14=Teléfono, 15=Celular, 16=FechaNacimiento, 17=LugarNacimiento, 18=Edad(ignorar)
        // 19=Sexo, 20=EstadoCivil, 21=Nacionalidad, 22=DNI, 23=CédulaId
        // 24=FechaIngreso, 25=FechaBaja, 26=Antigüedad(ignorar), 27=MotivoBaja
        // 28=Categoría(cargo), 29=Sección(sector), 30=Objetivo, 31=CUIL
        // 32=ModalidadContratacion, 33=OpciónHaberes, 34=Banco, 35=Sucursal
        // 36=DvSucursal, 37=TipoCuenta, 38=NumeroCuenta, 39=DvCuenta, 40=Sufijo, 41=CBU

        $legajo   = $this->str($r[0]);
        $apellido = $this->str($r[1]);
        $nombre   = $this->str($r[2]);

        if (empty($legajo) && empty($apellido)) return;  // fila vacía

        // ── Relaciones: Cargo / Sector / Objetivo ─────────────────────
        $cargoId   = $this->findOrCreate(Cargo::class,   'nombre', $this->str($r[28]));
        $sectorId  = $this->findOrCreate(Sector::class,  'nombre', $this->str($r[29]));
        $objetivoId = null;
        if ($obj = $this->str($r[30])) {
            $objetivo = Objetivo::firstOrCreate(['nombre' => $obj], ['nombre' => $obj]);
            $objetivoId = $objetivo->id;
        }

        // ── DNI: extrae solo los dígitos de "DNI 34543786" ───────────
        $dniRaw = $this->str($r[22]);
        $dni    = preg_replace('/\D/', '', $dniRaw);

        // ── Fechas: Excel serial → Carbon ────────────────────────────
        $fechaNac     = $this->excelFecha($r[16]);
        $fechaIngreso = $this->excelFecha($r[24]);
        $fechaBaja    = $this->excelFecha($r[25]);

        // ── Enums ─────────────────────────────────────────────────────
        $sexo = $this->mapSexo($this->str($r[19]));
        $estadoCivil = $this->mapEstadoCivil($this->str($r[20]));
        $modalidad   = $this->mapModalidad($this->str($r[32]));
        $tipoCuenta  = $this->mapTipoCuenta($this->str($r[37]));

        // ── CBU: el Excel lo guarda como float científico ─────────────
        $cbu = $this->str($r[41]);
        if (is_numeric($cbu) && str_contains($cbu, 'E')) {
            $cbu = number_format((float)$cbu, 0, '', '');
        }

        // ── Datos bancarios ───────────────────────────────────────────
        $sucursal  = $this->str($r[35]);
        $dvSuc     = $this->str($r[36]);
        $numCuenta = $this->str($r[38]);
        $dvCuenta  = $this->str($r[39]);
        $sufijo    = $this->str($r[40]);

        $data = [
            'legajo'               => $legajo,
            'apellido'             => $apellido,
            'nombre'               => $nombre,
            'calle'                => $this->str($r[3]),
            'numero'               => $this->str($r[4]),
            'piso'                 => $this->str($r[5]),
            'departamento'         => $this->str($r[6]),
            'entreCalle'           => $this->str($r[7]),
            'yCalle'               => $this->str($r[8]),
            'barrio'               => $this->str($r[9]),
            'localidad'            => $this->str($r[10]),
            'partido'              => $this->str($r[11]),
            'provincia'            => $this->str($r[12]),
            'codigoPostal'         => $this->str($r[13]),
            'telefono'             => $this->str($r[14]),
            'celular'              => $this->str($r[15]),
            'fechaNacimiento'      => $fechaNac,
            'lugarNacimiento'      => $this->str($r[17]),
            'sexo'                 => $sexo,
            'estadoCivil'          => $estadoCivil,
            'nacionalidad'         => $this->str($r[21]),
            'dni'                  => $dni ?: null,
            'cedulaIdentidad'      => $this->str($r[23]) === '0' ? null : $this->str($r[23]),
            'fechaIngreso'         => $fechaIngreso,
            'fechaBaja'            => $fechaBaja,
            'motivoBaja'           => $this->str($r[27]),
            'cargoId'              => $cargoId,
            'sectorId'             => $sectorId,
            'objetivoId'           => $objetivoId,
            'cuil'                 => $this->str($r[31]),
            'modalidadContratacion'=> $modalidad,
            'opcionHaberes'        => $this->str($r[33]),
            'banco'                => $this->str($r[34]),
            'sucursal'             => $sucursal ?: null,
            'dvSucursal'           => $dvSuc ?: null,
            'tipoCuenta'           => $tipoCuenta,
            'numeroCuenta'         => $numCuenta ?: null,
            'dvCuenta'             => $dvCuenta ?: null,
            'sufijoCuenta'         => $sufijo ?: null,
            'cbu'                  => $cbu ?: null,
            'activo'               => empty($fechaBaja),
        ];

        // Buscar por legajo (clave natural) → upsert
        $existente = Empleado::where('legajo', $legajo)->first();
        if ($existente) {
            $existente->update($data);
            $this->actualizados++;
        } else {
            Empleado::create($data);
            $this->importados++;
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────

    private function str(mixed $val): string
    {
        return trim((string)($val ?? ''));
    }

    private function excelFecha(mixed $val): ?string
    {
        if (empty($val) || $val === 0) return null;
        if (is_numeric($val) && $val > 1) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float)$val))
                         ->format('Y-m-d');
        }
        // Si ya es string de fecha
        try {
            return Carbon::parse($val)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function findOrCreate(string $model, string $campo, string $valor): ?int
    {
        if (empty($valor)) return null;
        $registro = $model::firstOrCreate([$campo => $valor]);
        return $registro->id;
    }

    private function mapSexo(string $v): ?string
    {
        return match (strtolower(trim($v))) {
            'masculino', 'm' => Sexo::Masculino->value,
            'femenino',  'f' => Sexo::Femenino->value,
            default          => null,
        };
    }

    private function mapEstadoCivil(string $v): ?string
    {
        return match (strtolower(trim($v))) {
            'soltero', 'soltera'                             => EstadoCivil::Soltero->value,
            'casado', 'casada'                               => EstadoCivil::Casado->value,
            'divorciado', 'divorciada'                       => EstadoCivil::Divorciado->value,
            'viudo', 'viuda'                                 => EstadoCivil::Viudo->value,
            'separado', 'separada'                           => EstadoCivil::Separado->value,
            'unión convivencial', 'union convivencial',
            'pareja de hecho', 'concubino', 'concubina'     => EstadoCivil::UnionConvivencial->value,
            default                                          => null,
        };
    }

    private function mapModalidad(string $v): ?string
    {
        $v = strtolower(trim($v));
        if (str_contains($v, 'indeterminado') || str_contains($v, 'efectivo')) {
            return ModalidadContratacion::Efectivo->value;
        }
        if (str_contains($v, 'contratado') || str_contains($v, 'contrato')) {
            return ModalidadContratacion::Contratado->value;
        }
        if (str_contains($v, 'pasante') || str_contains($v, 'pasantía')) {
            return ModalidadContratacion::Pasante->value;
        }
        if (str_contains($v, 'temporario') || str_contains($v, 'temporal')) {
            return ModalidadContratacion::Temporario->value;
        }
        if (str_contains($v, 'permanente') || str_contains($v, 'planta')) {
            return ModalidadContratacion::PlantaPermanente->value;
        }
        return null;
    }

    private function mapTipoCuenta(string $v): ?string
    {
        $v = strtolower(trim($v));
        if (str_contains($v, 'ahorro') || str_contains($v, 'caja')) {
            return TipoCuenta::CajaDeAhorro->value;
        }
        if (str_contains($v, 'corriente')) {
            return TipoCuenta::CuentaCorriente->value;
        }
        return null;
    }
}
