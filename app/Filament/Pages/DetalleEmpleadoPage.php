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
    public ?int $editandoId             = null;
    public      $editTurnoId            = null;
    public      $editObjetivoId         = null;
    public string $editEstado           = 'programado';
    public string $editObservacion      = '';
    public string $editHoraEntradaCustom = '';
    public string $editHoraSalidaCustom  = '';

    // Ausencia dentro del modal de edición
    public ?int  $editAusenciaId          = null;
    public bool  $editAusenciaRegistrar   = false;
    public string $editAusenciaTipo       = 'licencia_medica';
    public string $editAusenciaFechaInicio = '';
    public string $editAusenciaFechaFin    = '';
    public string $editAusenciaMotivo      = '';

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
            ->whereIn('estado', ['aprobado', 'pendiente'])
            ->where('fecha_fin',    '>=', $primero)
            ->where('fecha_inicio', '<=', $ultimo)
            ->get();

        $empBase = \App\Models\Empleado::with('turno')->find($this->empleadoId);

        return ProgramacionTurno::where('empleado_id', $this->empleadoId)
            ->whereBetween('fecha', [$primero, $ultimo])
            ->with(['turno', 'objetivo'])
            ->orderBy('fecha')
            ->get()
            ->sortBy(fn ($p) => $p->fecha->toDateString() . ($p->turno?->hora_entrada ?? '99:99'))
            ->values()
            ->map(function ($prog) use ($ausenciasAprobadas, $empBase) {
                $fecha = Carbon::parse($prog->fecha);
                $turno = $prog->turno;
                $esFer = FeriadoService::esFeriado($fecha);

                $franjas        = ['diurnas' => null, 'nocturnas' => null, 'total' => null];
                $franjasPagadas = ['diurnas' => null, 'nocturnas' => null, 'total' => null];
                $horasFeriado   = 0.0;
                $esFerSiguiente = false;

                $horaEntradaEfectiva = $prog->hora_entrada_custom ?? $turno?->hora_entrada;
                $horaSalidaEfectiva  = $prog->hora_salida_custom  ?? $turno?->hora_salida;

                $ausenciaHoy = $ausenciasAprobadas->first(
                    fn ($a) => $a->fecha_inicio->lte($fecha) && $a->fecha_fin->gte($fecha)
                );
                $tieneAusencia = $ausenciaHoy !== null;

                $franjasEsperadas = ['diurnas' => null, 'nocturnas' => null, 'total' => null];
                if ($tieneAusencia) {
                    $esVacaciones = ($ausenciaHoy->tipo === 'vacaciones');
                    $heAus = $horaEntradaEfectiva;
                    $hsAus = $horaSalidaEfectiva;
                    if (! $heAus || ! $hsAus) {
                        if ($esVacaciones && $empBase?->turno?->hora_entrada && $empBase->turno->hora_salida) {
                            $heAus = $empBase->turno->hora_entrada;
                            $hsAus = $empBase->turno->hora_salida;
                        }
                    }
                    if ($heAus && $hsAus) {
                        $franjasEsperadas = CalculadorHorasService::calcularFranjas(
                            Carbon::parse($fecha->toDateString() . ' ' . $heAus),
                            Carbon::parse($fecha->toDateString() . ' ' . $hsAus)
                        );
                    }
                }

                if (! $tieneAusencia && $horaEntradaEfectiva && $horaSalidaEfectiva) {
                    $entradaDt = Carbon::parse($fecha->toDateString() . ' ' . $horaEntradaEfectiva);
                    $salidaDt  = Carbon::parse($fecha->toDateString() . ' ' . $horaSalidaEfectiva);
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
                        $salidaNextDt = Carbon::parse($fechaSiguiente->toDateString() . ' ' . $horaSalidaEfectiva);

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

        $this->editandoId            = $id;
        $this->editTurnoId           = $prog->turno_id;
        $this->editObjetivoId        = $prog->objetivo_id;
        $this->editEstado            = $prog->estado ?? 'programado';
        $this->editObservacion       = $prog->observacion ?? '';
        $this->editHoraEntradaCustom = $prog->hora_entrada_custom
            ? substr($prog->hora_entrada_custom, 0, 5)
            : '';
        $this->editHoraSalidaCustom  = $prog->hora_salida_custom
            ? substr($prog->hora_salida_custom, 0, 5)
            : '';

        // Pre-cargar ausencia existente para este empleado/fecha
        $fechaStr = $prog->fecha instanceof Carbon
            ? $prog->fecha->toDateString()
            : substr((string) $prog->fecha, 0, 10);

        $ausExistente = Ausencia::where('empleado_id', $prog->empleado_id)
            ->where('fecha_inicio', '<=', $fechaStr)
            ->where('fecha_fin',    '>=', $fechaStr)
            ->first();

        // Pre-carga info de ausencia existente pero NO activa el checkbox automáticamente.
        // El usuario debe marcarlo explícitamente para crear o modificar.
        $this->editAusenciaId          = $ausExistente?->id;
        $this->editAusenciaRegistrar   = false;
        $this->editAusenciaTipo        = $ausExistente?->tipo        ?? 'licencia_medica';
        $this->editAusenciaFechaInicio = $ausExistente?->fecha_inicio?->toDateString() ?? $fechaStr;
        $this->editAusenciaFechaFin    = $ausExistente?->fecha_fin?->toDateString()    ?? $fechaStr;
        $this->editAusenciaMotivo      = $ausExistente?->motivo ?? '';
    }

    public function quitarAusencia(): void
    {
        if (! $this->canEdit() || ! $this->editAusenciaId) return;

        Ausencia::find($this->editAusenciaId)?->delete();

        $this->editAusenciaId          = null;
        $this->editAusenciaRegistrar   = false;
        $this->editAusenciaTipo        = 'licencia_medica';
        $this->editAusenciaFechaInicio = '';
        $this->editAusenciaFechaFin    = '';
        $this->editAusenciaMotivo      = '';

        Notification::make()->success()->title('Ausencia eliminada')->send();
    }

    public function cerrarEdicion(): void
    {
        $this->editandoId             = null;
        $this->editHoraEntradaCustom  = '';
        $this->editHoraSalidaCustom   = '';
        $this->editAusenciaId         = null;
        $this->editAusenciaRegistrar  = false;
        $this->editAusenciaTipo       = 'licencia_medica';
        $this->editAusenciaFechaInicio = '';
        $this->editAusenciaFechaFin    = '';
        $this->editAusenciaMotivo      = '';
    }

    public function guardarTurno(): void
    {
        if (! $this->canEdit() || ! $this->editandoId) return;

        $prog = ProgramacionTurno::find($this->editandoId);
        if (! $prog) return;

        $hasEntrada = $this->editHoraEntradaCustom !== '';
        $hasSalida  = $this->editHoraSalidaCustom  !== '';
        if ($hasEntrada !== $hasSalida) {
            Notification::make()
                ->danger()
                ->title('Horario incompleto')
                ->body('Ingresá tanto la entrada como la salida, o dejá ambas vacías.')
                ->send();
            return;
        }

        $turno = $this->editTurnoId
            ? \App\Models\Turno::find((int) $this->editTurnoId)
            : null;

        $horaEntrada = $this->editHoraEntradaCustom ?: $turno?->hora_entrada;
        $horaSalida  = $this->editHoraSalidaCustom  ?: $turno?->hora_salida;

        $overlap = ProgramacionTurno::findOverlap(
            empleadoId:  $prog->empleado_id,
            fecha:       $prog->fecha->toDateString(),
            horaEntrada: $horaEntrada,
            horaSalida:  $horaSalida,
            excludeId:   $prog->id,
        );

        if ($overlap) {
            $t        = $overlap->turno;
            $existEnt = $overlap->hora_entrada_custom ?? $t?->hora_entrada;
            $existSal = $overlap->hora_salida_custom  ?? $t?->hora_salida;
            Notification::make()
                ->danger()
                ->title('Superposición de horario')
                ->body("Ya existe \"{$t?->nombre}\" ({$existEnt} - {$existSal}) en esa fecha y el horario se superpone.")
                ->persistent()
                ->send();
            return;
        }

        $prog->update([
            'turno_id'            => $this->editTurnoId    ? (int) $this->editTurnoId    : null,
            'objetivo_id'         => $this->editObjetivoId ? (int) $this->editObjetivoId : null,
            'estado'              => $this->editEstado,
            'observacion'         => $this->editObservacion ?: null,
            'hora_entrada_custom' => $this->editHoraEntradaCustom ?: null,
            'hora_salida_custom'  => $this->editHoraSalidaCustom  ?: null,
            'user_id'             => auth()->id(),
        ]);

        if ($this->editAusenciaRegistrar) {
            $ausenciaData = [
                'tipo'         => $this->editAusenciaTipo,
                'fecha_inicio' => $this->editAusenciaFechaInicio,
                'fecha_fin'    => $this->editAusenciaFechaFin,
                'motivo'       => $this->editAusenciaMotivo ?: null,
                'estado'       => 'aprobado',
                'user_id'      => auth()->id(),
            ];

            if ($this->editAusenciaId) {
                Ausencia::find($this->editAusenciaId)?->update($ausenciaData);
            } else {
                Ausencia::create(array_merge($ausenciaData, [
                    'empleado_id' => $prog->empleado_id,
                ]));
            }
        }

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
        $totalDias        = 0;
        $totalHoras       = 0.0;
        $totalDiurnas     = 0.0;
        $totalNoct        = 0.0;
        $horasPagadas     = 0.0;
        $diurnasPagadas   = 0.0;
        $noctPagadas      = 0.0;
        $horasFeriado     = 0.0;
        $diasFeriado      = 0;
        $diasAplicado     = 0;
        $sinHoras         = 0;
        $horasPorAusencia = [];
        $horasPorObjetivo = [];

        // Group by date so day-level counters are not inflated by multiple shifts per day
        $porFecha = collect($filas)->groupBy(fn ($f) => $f['fecha']->toDateString());

        foreach ($porFecha as $filasDelDia) {
            $totalDias++;
            $primera = $filasDelDia->first();

            if ($primera['esFer']) $diasFeriado++;

            if ($filasDelDia->contains(fn ($f) => $f['prog']->estado === 'aplicado')) {
                $diasAplicado++;
            }

            $diaConHoras     = false;
            $ausenciaContada = false;

            foreach ($filasDelDia as $f) {
                if ($f['franjas']['total'] !== null) {
                    $diaConHoras     = true;
                    $totalHoras     += $f['franjas']['total'];
                    $totalDiurnas   += $f['franjas']['diurnas'];
                    $totalNoct      += $f['franjas']['nocturnas'];
                    $horasPagadas   += $f['franjasPagadas']['total'];
                    $diurnasPagadas += $f['franjasPagadas']['diurnas'];
                    $noctPagadas    += $f['franjasPagadas']['nocturnas'];
                    $horasFeriado   += $f['horasFeriado'];

                    $objId  = $f['prog']->objetivo_id;
                    $objKey = $objId ?? 0;
                    if (! isset($horasPorObjetivo[$objKey])) {
                        $horasPorObjetivo[$objKey] = [
                            'nombre' => $f['prog']->objetivo?->nombre ?? 'Sin objetivo',
                            'horas'  => 0.0,
                        ];
                    }
                    $horasPorObjetivo[$objKey]['horas'] += $f['franjas']['total'];
                }

                if (! $ausenciaContada && $f['tieneAusencia'] && ($f['ausenciaObj'] ?? null)) {
                    $tipo = $f['ausenciaObj']->tipo ?? 'otro';
                    $hrs  = $f['franjasEsperadas']['total'] ?? 0.0;
                    if ($hrs > 0) {
                        $horasPorAusencia[$tipo]  = ($horasPorAusencia[$tipo] ?? 0.0) + $hrs;
                        $ausenciaContada = true;
                    }
                }
            }

            if (! $diaConHoras && ! $primera['tieneAusencia']) {
                $sinHoras++;
            }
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
            foreach ($ausencias->whereIn('estado', ['aprobado', 'pendiente']) as $aus) {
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
            'horasPorObjetivo' => $horasPorObjetivo,
            'diasFranco'       => $diasFranco,
        ];
    }
}
