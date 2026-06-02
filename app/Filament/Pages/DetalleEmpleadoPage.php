<?php

namespace App\Filament\Pages;

use App\Exports\TurnosGridExport;
use App\Models\Ausencia;
use App\Models\Empleado;
use App\Models\EntregaIndumentaria;
use App\Models\Objetivo;
use App\Models\ProgramacionTurno;
use App\Models\Turno;
use App\Services\CalculadorHorasService;
use App\Services\FeriadoService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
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

    // Edición inline de turno
    public ?int $editandoId      = null;
    public      $editTurnoId     = null;
    public      $editObjetivoId  = null;
    public string $editEstado    = 'programado';
    public string $editObservacion = '';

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

        $ausenciasAprobadas = Ausencia::where('empleado_id', $this->empleadoId)
            ->where('estado', 'aprobado')
            ->where('fecha_fin',    '>=', $primero)
            ->where('fecha_inicio', '<=', $ultimo)
            ->get();

        $empBase = \App\Models\Empleado::with('turno')->find($this->empleadoId);

        return ProgramacionTurno::where('empleado_id', $this->empleadoId)
            ->whereBetween('fecha', [$primero, $ultimo])
            ->with(['turno', 'objetivo'])
            ->orderBy('fecha')
            ->get()
            ->map(function ($prog) use ($ausenciasAprobadas, $empBase) {
                $fecha = Carbon::parse($prog->fecha);
                $turno = $prog->turno;
                $esFer = FeriadoService::esFeriado($fecha);

                $franjas        = ['diurnas' => null, 'nocturnas' => null, 'total' => null];
                $franjasPagadas = ['diurnas' => null, 'nocturnas' => null, 'total' => null];
                $horasFeriado   = 0.0;
                $esFerSiguiente = false;

                $ausenciaHoy = $ausenciasAprobadas->first(
                    fn ($a) => $a->fecha_inicio->lte($fecha) && $a->fecha_fin->gte($fecha)
                );
                $tieneAusencia = $ausenciaHoy !== null;

                $franjasEsperadas = ['diurnas' => null, 'nocturnas' => null, 'total' => null];
                if ($tieneAusencia) {
                    $esVacaciones = ($ausenciaHoy->tipo === 'vacaciones');
                    // Vacaciones: turno prog → turno base como fallback
                    // Licencias y otras: solo turno prog con horas (sin fallback al base)
                    if ($turno && $turno->hora_entrada && $turno->hora_salida) {
                        $turnoCalc = $turno;
                    } elseif ($esVacaciones && $empBase?->turno?->hora_entrada && $empBase->turno->hora_salida) {
                        $turnoCalc = $empBase->turno;
                    } else {
                        $turnoCalc = null;
                    }
                    if ($turnoCalc) {
                        $franjasEsperadas = CalculadorHorasService::calcularFranjas(
                            Carbon::parse($fecha->toDateString() . ' ' . $turnoCalc->hora_entrada),
                            Carbon::parse($fecha->toDateString() . ' ' . $turnoCalc->hora_salida)
                        );
                    }
                }

                if (! $tieneAusencia && $turno && $turno->hora_entrada && $turno->hora_salida) {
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
                    'prog'             => $prog,
                    'fecha'            => $fecha,
                    'turno'            => $turno,
                    'esFer'            => $esFer || $esFerSiguiente,
                    'horasFeriado'     => $horasFeriado,
                    'franjas'          => $franjas,
                    'franjasPagadas'   => $franjasPagadas,
                    'tieneAusencia'    => $tieneAusencia,
                    'ausenciaObj'      => $ausenciaHoy,
                    'franjasEsperadas' => $franjasEsperadas,
                ];
            })
            ->toArray();
    }

    public function canEdit(): bool
    {
        return auth()->user()?->hasAnyRole(['super_admin', 'rrhh', 'supervisor']) ?? false;
    }

    public function getTurnos(): \Illuminate\Database\Eloquent\Collection
    {
        return Turno::orderBy('nombre')->get();
    }

    public function getObjetivos(): \Illuminate\Database\Eloquent\Collection
    {
        return Objetivo::orderBy('nombre')->get();
    }

    public function abrirEdicion(int $id): void
    {
        $prog = ProgramacionTurno::find($id);
        if (! $prog) return;

        $this->editandoId      = $id;
        $this->editTurnoId     = $prog->turno_id;
        $this->editObjetivoId  = $prog->objetivo_id;
        $this->editEstado      = $prog->estado ?? 'programado';
        $this->editObservacion = $prog->observacion ?? '';
    }

    public function cerrarEdicion(): void
    {
        $this->editandoId = null;
    }

    public function guardarTurno(): void
    {
        if (! $this->canEdit() || ! $this->editandoId) return;

        $prog = ProgramacionTurno::find($this->editandoId);
        if (! $prog) return;

        $prog->update([
            'turno_id'    => $this->editTurnoId    ? (int) $this->editTurnoId    : null,
            'objetivo_id' => $this->editObjetivoId ? (int) $this->editObjetivoId : null,
            'estado'      => $this->editEstado,
            'observacion' => $this->editObservacion ?: null,
            'user_id'     => auth()->id(),
        ]);

        $this->cerrarEdicion();

        Notification::make()
            ->title('Turno actualizado correctamente')
            ->success()
            ->send();
    }

    public function getAusencias(): \Illuminate\Database\Eloquent\Collection
    {
        if (! $this->empleadoId) return new \Illuminate\Database\Eloquent\Collection();

        $primero = Carbon::create($this->anio, $this->mes, 1)->toDateString();
        $ultimo  = Carbon::create($this->anio, $this->mes, 1)->endOfMonth()->toDateString();

        return Ausencia::where('empleado_id', $this->empleadoId)
            ->where('fecha_fin',   '>=', $primero)
            ->where('fecha_inicio', '<=', $ultimo)
            ->orderBy('fecha_inicio')
            ->get();
    }

    public function getEntregas(): \Illuminate\Database\Eloquent\Collection
    {
        if (! $this->empleadoId) return new \Illuminate\Database\Eloquent\Collection();

        return EntregaIndumentaria::where('empleado_id', $this->empleadoId)
            ->with('indumentaria')
            ->orderBy('fecha_entrega', 'desc')
            ->get();
    }

    public function getResumen(array $filas, ?\Illuminate\Database\Eloquent\Collection $ausencias = null): array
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
        $horasPorAusencia = [];

        foreach ($filas as $f) {
            if ($f['franjas']['total'] !== null) {
                $totalHoras     += $f['franjas']['total'];
                $totalDiurnas   += $f['franjas']['diurnas'];
                $totalNoct      += $f['franjas']['nocturnas'];
                $horasPagadas   += $f['franjasPagadas']['total'];
                $diurnasPagadas += $f['franjasPagadas']['diurnas'];
                $noctPagadas    += $f['franjasPagadas']['nocturnas'];
                $horasFeriado   += $f['horasFeriado'];
            } elseif (! $f['tieneAusencia']) {
                $sinHoras++;
            }

            if ($f['tieneAusencia'] && ($f['ausenciaObj'] ?? null)) {
                $tipo = $f['ausenciaObj']->tipo ?? 'otro';
                $hrs  = $f['franjasEsperadas']['total'] ?? 0.0;
                if ($hrs > 0) {
                    $horasPorAusencia[$tipo] = ($horasPorAusencia[$tipo] ?? 0.0) + $hrs;
                }
            }

            if ($f['esFer'])                       $diasFeriado++;
            if ($f['prog']->estado === 'aplicado') $diasAplicado++;
        }

        // Ausencia days NOT covered by any programación (e.g. weekends during vacation)
        if ($ausencias && $ausencias->count() > 0) {
            $progDates = array_flip(array_map(fn ($f) => $f['fecha']->toDateString(), $filas));
            $emp       = \App\Models\Empleado::with('turno')->find($this->empleadoId);
            $mesInicio = Carbon::create($this->anio, $this->mes, 1);
            $mesFin    = Carbon::create($this->anio, $this->mes, 1)->endOfMonth();

            // Días de ausencia sin programación: usar turno base para TODOS los tipos.
            // (El caso "prog FRANCO durante licencia" ya se excluye en getFilas — acá
            //  solo llegamos a días donde directamente no existe programación.)
            $diasSoloAusencia = 0;
            foreach ($ausencias->where('estado', 'aprobado') as $aus) {
                $diaAus = Carbon::parse(max($aus->fecha_inicio->toDateString(), $mesInicio->toDateString()));
                $finAus = Carbon::parse(min($aus->fecha_fin->toDateString(), $mesFin->toDateString()));

                while ($diaAus->lte($finAus)) {
                    $ds = $diaAus->toDateString();
                    if (! array_key_exists($ds, $progDates)) {
                        $diasSoloAusencia++;
                        if ($emp?->turno?->hora_entrada && $emp->turno->hora_salida) {
                            $fr = CalculadorHorasService::calcularFranjas(
                                Carbon::parse($ds . ' ' . $emp->turno->hora_entrada),
                                Carbon::parse($ds . ' ' . $emp->turno->hora_salida)
                            );
                            if (($fr['total'] ?? 0.0) > 0) {
                                $tipo = $aus->tipo ?? 'otro';
                                $horasPorAusencia[$tipo] = ($horasPorAusencia[$tipo] ?? 0.0) + $fr['total'];
                            }
                        }
                    }
                    $diaAus->addDay();
                }
            }
        }

        $diasEnMes  = Carbon::create($this->anio, $this->mes, 1)->daysInMonth;
        $diasFranco = max(0, $diasEnMes - $totalDias - ($diasSoloAusencia ?? 0));

        return [
            'totalDias'        => $totalDias,
            'totalHoras'       => round($totalHoras, 2),
            'totalDiurnas'     => round($totalDiurnas, 2),
            'totalNoct'        => round($totalNoct, 2),
            'horasPagadas'     => round($horasPagadas, 2),
            'diurnasPagadas'   => round($diurnasPagadas, 2),
            'noctPagadas'      => round($noctPagadas, 2),
            'horasFeriado'     => round($horasFeriado, 2),
            'diasFeriado'      => $diasFeriado,
            'diasAplicado'     => $diasAplicado,
            'sinHoras'         => $sinHoras,
            'horasPorAusencia' => $horasPorAusencia,
            'diasFranco'       => $diasFranco,
        ];
    }
}
