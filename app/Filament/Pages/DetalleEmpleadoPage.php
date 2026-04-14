<?php

namespace App\Filament\Pages;

use App\Exports\TurnosGridExport;
use App\Models\Empleado;
use App\Models\ProgramacionTurno;
use App\Services\CalculadorHorasService;
use App\Services\FeriadoService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class DetalleEmpleadoPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-identification';
    protected static string|\UnitEnum|null   $navigationGroup = 'Turnos';
    protected static ?int                    $navigationSort  = 2;
    protected static ?string                 $title           = 'Detalle de Empleado';
    protected string                         $view            = 'filament.pages.detalle-empleado';

    public ?int $empleadoId = null;
    public int  $mes;
    public int  $anio;

    public function mount(): void
    {
        $this->mes  = now()->month;
        $this->anio = now()->year;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportar')
                ->label('Exportar Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn () => $this->empleadoId !== null)
                ->action(function () {
                    $emp = $this->getEmpleadoActual();
                    if (! $emp) return;

                    $titulo   = strtoupper($emp->apellido . ' ' . $emp->nombre);
                    $meses    = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
                                 'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
                    $filename = "turnos_{$emp->legajo}_{$this->mes}_{$this->anio}.xlsx";

                    return (new TurnosGridExport(
                        collect([$emp]),
                        $this->mes,
                        $this->anio,
                        $titulo
                    ))->download($filename);
                }),
        ];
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

    public function getEmpleados(): Collection
    {
        return Empleado::where('activo', true)
            ->with('sector')
            ->orderBy('apellido')
            ->orderBy('nombre')
            ->get();
    }

    public function getEmpleadoActual(): ?Empleado
    {
        if (! $this->empleadoId) return null;
        return Empleado::with(['sector', 'cargo', 'turno'])->find($this->empleadoId);
    }

    public function getFilas(): array
    {
        if (! $this->empleadoId) return [];

        $primero = Carbon::create($this->anio, $this->mes, 1)->toDateString();
        $ultimo  = Carbon::create($this->anio, $this->mes, 1)->endOfMonth()->toDateString();

        return ProgramacionTurno::where('empleado_id', $this->empleadoId)
            ->whereBetween('fecha', [$primero, $ultimo])
            ->with(['turno', 'objetivo'])
            ->orderBy('fecha')
            ->get()
            ->map(function ($prog) {
                $fecha = Carbon::parse($prog->fecha);
                $turno = $prog->turno;
                $esFer = FeriadoService::esFeriado($fecha);

                $franjas        = ['diurnas' => null, 'nocturnas' => null, 'total' => null];
                $franjasPagadas = ['diurnas' => null, 'nocturnas' => null, 'total' => null];
                $horasFeriado   = 0.0;
                $esFerSiguiente = false;

                if ($turno && $turno->hora_entrada && $turno->hora_salida) {
                    $entradaDt = Carbon::parse($fecha->toDateString() . ' ' . $turno->hora_entrada);
                    $salidaDt  = Carbon::parse($fecha->toDateString() . ' ' . $turno->hora_salida);
                    $franjas   = CalculadorHorasService::calcularFranjas($entradaDt, $salidaDt);

                    $cruzaMedianoche = $salidaDt->lessThanOrEqualTo($entradaDt);

                    if (! $cruzaMedianoche) {
                        // ── Turno dentro del mismo día ────────────────────────
                        $mult = $esFer ? 2.0 : 1.0;
                        $franjasPagadas = [
                            'diurnas'   => round($franjas['diurnas']   * $mult, 2),
                            'nocturnas' => round($franjas['nocturnas'] * $mult, 2),
                            'total'     => round($franjas['total']     * $mult, 2),
                        ];
                        $horasFeriado = $esFer ? $franjas['total'] : 0.0;
                    } else {
                        // ── Turno que cruza la medianoche ─────────────────────
                        // Parte hasta medianoche = tramo del día actual
                        // Parte desde medianoche = tramo del día siguiente
                        $fechaSiguiente = $fecha->copy()->addDay();
                        $esFerSiguiente = FeriadoService::esFeriado($fechaSiguiente);

                        $medianoche   = $fechaSiguiente->copy()->startOfDay();
                        $salidaNextDt = Carbon::parse($fechaSiguiente->toDateString() . ' ' . $turno->hora_salida);

                        $f1 = CalculadorHorasService::calcularFranjas($entradaDt, $medianoche);
                        $f2 = CalculadorHorasService::calcularFranjas($medianoche, $salidaNextDt);

                        $mult1 = $esFer         ? 2.0 : 1.0;
                        $mult2 = $esFerSiguiente ? 2.0 : 1.0;

                        $franjasPagadas = [
                            'diurnas'   => round($f1['diurnas']   * $mult1 + $f2['diurnas']   * $mult2, 2),
                            'nocturnas' => round($f1['nocturnas'] * $mult1 + $f2['nocturnas'] * $mult2, 2),
                            'total'     => round($f1['total']     * $mult1 + $f2['total']     * $mult2, 2),
                        ];

                        $horasFeriado = round(
                            ($esFer         ? $f1['total'] : 0.0) +
                            ($esFerSiguiente ? $f2['total'] : 0.0),
                            2
                        );
                    }
                }

                return [
                    'prog'           => $prog,
                    'fecha'          => $fecha,
                    'turno'          => $turno,
                    'esFer'          => $esFer || $esFerSiguiente,
                    'horasFeriado'   => $horasFeriado,
                    'franjas'        => $franjas,
                    'franjasPagadas' => $franjasPagadas,
                ];
            })
            ->toArray();
    }

    public function getResumen(array $filas): array
    {
        $totalDias      = count($filas);
        $totalHoras     = 0.0;
        $totalDiurnas   = 0.0;
        $totalNoct      = 0.0;
        $horasPagadas   = 0.0;
        $diurnasPagadas = 0.0;
        $noctPagadas    = 0.0;
        $horasFeriado   = 0.0;
        $diasFeriado    = 0;
        $diasAplicado   = 0;
        $sinHoras       = 0;

        foreach ($filas as $f) {
            if ($f['franjas']['total'] !== null) {
                $totalHoras     += $f['franjas']['total'];
                $totalDiurnas   += $f['franjas']['diurnas'];
                $totalNoct      += $f['franjas']['nocturnas'];
                $horasPagadas   += $f['franjasPagadas']['total'];
                $diurnasPagadas += $f['franjasPagadas']['diurnas'];
                $noctPagadas    += $f['franjasPagadas']['nocturnas'];
                $horasFeriado   += $f['horasFeriado'];
            } else {
                $sinHoras++;
            }
            if ($f['esFer'])                       $diasFeriado++;
            if ($f['prog']->estado === 'aplicado') $diasAplicado++;
        }

        return [
            'totalDias'      => $totalDias,
            'totalHoras'     => round($totalHoras, 2),
            'totalDiurnas'   => round($totalDiurnas, 2),
            'totalNoct'      => round($totalNoct, 2),
            'horasPagadas'   => round($horasPagadas, 2),
            'diurnasPagadas' => round($diurnasPagadas, 2),
            'noctPagadas'    => round($noctPagadas, 2),
            'horasFeriado'   => round($horasFeriado, 2),
            'diasFeriado'    => $diasFeriado,
            'diasAplicado'   => $diasAplicado,
            'sinHoras'       => $sinHoras,
        ];
    }
}
