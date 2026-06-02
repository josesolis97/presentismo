<?php

namespace App\Filament\Pages;

use App\Enums\EstadoFichada;
use App\Models\Empleado;
use App\Models\Fichada;
use App\Models\ProgramacionTurno;
use App\Services\CalculadorHorasService;
use App\Services\FeriadoService;
use Carbon\Carbon;
use Filament\Pages\Page;

class ReporteHorasObjetivoPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-clock';
    protected static string|\UnitEnum|null   $navigationGroup = 'Administración';
    protected static ?int                    $navigationSort  = 10;
    protected static ?string                 $title           = 'Horas por Objetivo';
    protected string                         $view            = 'filament.pages.reporte-horas-objetivo';

    public int $mes;
    public int $anio;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public function mount(): void
    {
        $this->mes  = now()->month;
        $this->anio = now()->year;
    }

    public function mesAnterior(): void
    {
        $d = Carbon::create($this->anio, $this->mes, 1)->subMonth();
        $this->mes  = $d->month;
        $this->anio = $d->year;
    }

    public function mesSiguiente(): void
    {
        $d = Carbon::create($this->anio, $this->mes, 1)->addMonth();
        $this->mes  = $d->month;
        $this->anio = $d->year;
    }

    // ──────────────────────────────────────────
    // Cálculo principal
    // ──────────────────────────────────────────

    public function getDatos(): array
    {
        $desde = Carbon::create($this->anio, $this->mes, 1);
        $hasta = $desde->copy()->endOfMonth();

        $empleados = Empleado::where('activo', true)
            ->whereNotNull('objetivoId')
            ->with('objetivo')
            ->orderBy('apellido')
            ->orderBy('nombre')
            ->get();

        if ($empleados->isEmpty()) {
            return ['objetivos' => [], 'total' => $this->ceroBloque()];
        }

        $empIds = $empleados->pluck('id')->toArray();

        // ── Fichadas reales ───────────────────────────────────────────
        $fichadasPorEmp = Fichada::whereIn('empleado_id', $empIds)
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->where('estado_registro', 'activo')
            ->get()
            ->groupBy('empleado_id');

        // ── Programaciones proyectadas ────────────────────────────────
        // Solo las que tienen objetivo_id == empleado.objetivoId,
        // igual que DetalleObjetivoPage (que filtra por objetivo_id en la query)
        $empObjMap = $empleados->pluck('objetivoId', 'id')->toArray();

        $progsPorEmp = ProgramacionTurno::whereIn('empleado_id', $empIds)
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->where('estado', '!=', 'cancelado')
            ->with('turno')
            ->get()
            ->filter(fn ($p) => $p->turno
                             && $p->turno->tipo_turno !== 'franco'
                             && $p->turno->hora_entrada
                             && $p->turno->hora_salida
                             && (int) $p->objetivo_id === (int) ($empObjMap[$p->empleado_id] ?? 0))
            ->groupBy('empleado_id');

        $objetivos = [];
        $totalGen  = $this->ceroBloque();

        foreach ($empleados as $emp) {
            $real = $this->calcularReal($fichadasPorEmp->get($emp->id, collect()));
            $proy = $this->calcularProy($progsPorEmp->get($emp->id, collect()));

            if ($real['dias'] === 0 && $proy['dias'] === 0) continue;

            $objId     = $emp->objetivoId;
            $objNombre = $emp->objetivo->nombre ?? '—';

            if (! isset($objetivos[$objId])) {
                $objetivos[$objId] = [
                    'id'        => $objId,
                    'nombre'    => strtoupper($objNombre),
                    'empleados' => [],
                    'subtotal'  => $this->ceroBloque(),
                ];
            }

            $objetivos[$objId]['empleados'][] = [
                'nombre' => strtoupper($emp->apellido) . ', ' . $emp->nombre,
                'real'   => $real,
                'proy'   => $proy,
            ];

            $this->sumarBloque($objetivos[$objId]['subtotal']['real'], $real);
            $this->sumarBloque($objetivos[$objId]['subtotal']['proy'], $proy);
            $this->sumarBloque($totalGen['real'], $real);
            $this->sumarBloque($totalGen['proy'], $proy);
        }

        $objetivos = collect($objetivos)
            ->sortBy('nombre')
            ->values()
            ->toArray();

        return ['objetivos' => $objetivos, 'total' => $totalGen];
    }

    private function calcularReal(\Illuminate\Support\Collection $fichadas): array
    {
        $t = $this->ceroTotales();

        foreach ($fichadas as $f) {
            $estadoRaw  = $f->estado instanceof \BackedEnum ? $f->estado->value : (string) $f->estado;
            $estadoEnum = EstadoFichada::tryFrom($estadoRaw);

            if (! $estadoEnum?->esPresencia()) continue;
            if (! $f->hora_entrada || ! $f->hora_salida) continue;

            $fechaS  = $f->fecha instanceof Carbon ? $f->fecha->toDateString() : substr((string) $f->fecha, 0, 10);
            $entrada = Carbon::parse($fechaS . ' ' . $f->hora_entrada);
            $salida  = Carbon::parse($fechaS . ' ' . $f->hora_salida);
            $franjas = CalculadorHorasService::calcularFranjas($entrada, $salida);

            $t['dias']++;
            $t['diurnas']   += $franjas['diurnas'];
            $t['nocturnas'] += $franjas['nocturnas'];
            $t['total']     += $franjas['total'];

            if (FeriadoService::esFeriado(Carbon::parse($fechaS))) {
                $t['fer_diurnas']   += $franjas['diurnas'];
                $t['fer_nocturnas'] += $franjas['nocturnas'];
                $t['feriado']       += $franjas['total'];
            }
        }

        return $this->redondear($t);
    }

    private function calcularProy(\Illuminate\Support\Collection $progs): array
    {
        $t = $this->ceroTotales();

        foreach ($progs as $p) {
            $turno = $p->turno;

            $fechaS  = $p->fecha instanceof Carbon ? $p->fecha->toDateString() : substr((string) $p->fecha, 0, 10);
            $entrada = Carbon::parse($fechaS . ' ' . $turno->hora_entrada);
            $salida  = Carbon::parse($fechaS . ' ' . $turno->hora_salida);
            $franjas = CalculadorHorasService::calcularFranjas($entrada, $salida);

            $t['dias']++;
            $t['diurnas']   += $franjas['diurnas'];
            $t['nocturnas'] += $franjas['nocturnas'];
            $t['total']     += $franjas['total'];

            if (FeriadoService::esFeriado(Carbon::parse($fechaS))) {
                $t['fer_diurnas']   += $franjas['diurnas'];
                $t['fer_nocturnas'] += $franjas['nocturnas'];
                $t['feriado']       += $franjas['total'];
            }
        }

        return $this->redondear($t);
    }

    private function ceroTotales(): array
    {
        return ['dias' => 0, 'diurnas' => 0.0, 'nocturnas' => 0.0, 'total' => 0.0,
                'feriado' => 0.0, 'fer_diurnas' => 0.0, 'fer_nocturnas' => 0.0,
                'pag_diurnas' => 0.0, 'pag_nocturnas' => 0.0, 'pagadas' => 0.0];
    }

    private function ceroBloque(): array
    {
        return ['real' => $this->ceroTotales(), 'proy' => $this->ceroTotales()];
    }

    private function sumarBloque(array &$dest, array $src): void
    {
        $dest['dias']          += $src['dias'];
        $dest['diurnas']       += $src['diurnas'];
        $dest['nocturnas']     += $src['nocturnas'];
        $dest['total']         += $src['total'];
        $dest['feriado']       += $src['feriado'];
        $dest['fer_diurnas']   += $src['fer_diurnas'];
        $dest['fer_nocturnas'] += $src['fer_nocturnas'];
        $dest['pag_diurnas']   += $src['pag_diurnas'];
        $dest['pag_nocturnas'] += $src['pag_nocturnas'];
        $dest['pagadas']       += $src['pagadas'];
    }

    private function redondear(array $t): array
    {
        return [
            'dias'          => $t['dias'],
            'diurnas'       => round($t['diurnas'],       2),
            'nocturnas'     => round($t['nocturnas'],     2),
            'total'         => round($t['total'],         2),
            'feriado'       => round($t['feriado'],       2),
            'fer_diurnas'   => round($t['fer_diurnas'],   2),
            'fer_nocturnas' => round($t['fer_nocturnas'], 2),
            // Pagadas: días normales × 1 + días feriado × 2 = total + feriado
            'pag_diurnas'   => round($t['diurnas']   + $t['fer_diurnas'],   2),
            'pag_nocturnas' => round($t['nocturnas'] + $t['fer_nocturnas'], 2),
            'pagadas'       => round($t['total']     + $t['feriado'],       2),
        ];
    }

    // ──────────────────────────────────────────
    // Export
    // ──────────────────────────────────────────

    public function exportarExcel(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $datos    = $this->getDatos();
        $filename = 'horas_objetivo_' . $this->anio . '_' . str_pad($this->mes, 2, '0', STR_PAD_LEFT) . '.xlsx';

        return (new \App\Exports\ReporteHorasObjetivoExport($datos, $this->mes, $this->anio))->download($filename);
    }
}
