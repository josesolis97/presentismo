<?php

namespace App\Filament\Pages;

use App\Models\Empleado;
use App\Models\Objetivo;
use App\Models\ProgramacionTurno;
use App\Models\Turno;
use App\Services\CalculadorHorasService;
use App\Services\FeriadoService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GrillaTurnosPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-calendar-days';
    protected static string|\UnitEnum|null   $navigationGroup = 'Turnos';
    protected static ?int                    $navigationSort  = 1;
    protected static ?string                 $title           = 'Grilla de Turnos';
    protected string                         $view            = 'filament.pages.grilla-turnos';

    public int   $mes;
    public int   $anio;
    /** @var string[]  fechas Y-m-d seleccionadas */
    public array $diasSeleccionados = [];
    /** @var array<int, array{empleado_id:string, turno_id:string, objetivo_id:string}>  filas del formulario */
    public array $filas = [
        ['empleado_id' => '', 'turno_id' => '', 'objetivo_id' => ''],
    ];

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
        $this->diasSeleccionados = [];
    }

    public function mesSiguiente(): void
    {
        $d = Carbon::create($this->anio, $this->mes, 1)->addMonth();
        $this->mes  = $d->month;
        $this->anio = $d->year;
        $this->diasSeleccionados = [];
    }

    public function toggleDia(string $fecha): void
    {
        if (in_array($fecha, $this->diasSeleccionados)) {
            $this->diasSeleccionados = array_values(
                array_filter($this->diasSeleccionados, fn ($d) => $d !== $fecha)
            );
        } else {
            $this->diasSeleccionados[] = $fecha;
            sort($this->diasSeleccionados);
        }
    }

    public function limpiarSeleccion(): void
    {
        $this->diasSeleccionados = [];
        $this->filas = [['empleado_id' => '', 'turno_id' => '', 'objetivo_id' => '']];
    }

    public function agregarFila(): void
    {
        $this->filas[] = ['empleado_id' => '', 'turno_id' => '', 'objetivo_id' => ''];
    }

    public function quitarFila(int $idx): void
    {
        array_splice($this->filas, $idx, 1);
        $this->filas = array_values($this->filas);
    }

    public function guardarAsignaciones(): void
    {
        $guardadas    = 0;
        $omitidas     = 0;
        $reemplazadas = 0;
        $francos      = 0;
        $warnings     = [];

        try {
            DB::transaction(function () use (&$guardadas, &$omitidas, &$reemplazadas, &$francos, &$warnings) {
                $turnoFranco = Turno::where('tipo_turno', 'franco')->first();

                // Todos los días del mes para calcular los no seleccionados
                $primeroDiaMes = Carbon::create($this->anio, $this->mes, 1);
                $todosLosDias  = [];
                for ($d = $primeroDiaMes->copy(); $d->month === $this->mes; $d->addDay()) {
                    $todosLosDias[] = $d->toDateString();
                }
                $diasNoSeleccionados = array_diff($todosLosDias, $this->diasSeleccionados);

                foreach ($this->filas as $fila) {
                    $empId      = $fila['empleado_id']  !== '' ? (int) $fila['empleado_id']  : null;
                    $turnoId    = $fila['turno_id']      !== '' ? (int) $fila['turno_id']      : null;
                    $objetivoId = ($fila['objetivo_id'] ?? '') !== '' ? (int) $fila['objetivo_id'] : null;

                    if (! $empId || ! $turnoId) { $omitidas++; continue; }

                    // Días seleccionados → turno asignado
                    foreach ($this->diasSeleccionados as $fecha) {
                        $prog = ProgramacionTurno::where('empleado_id', $empId)
                            ->where('fecha', $fecha)
                            ->where('estado', '!=', 'cancelado')
                            ->with('turno', 'empleado')
                            ->first();

                        if ($prog) {
                            if ($prog->turno_id !== $turnoId) {
                                $nombreAnterior = $prog->turno?->nombre ?? '?';
                                $prog->update(['turno_id' => $turnoId, 'objetivo_id' => $objetivoId, 'user_id' => auth()->id()]);
                                $warnings[] = "{$prog->empleado?->apellido} — {$fecha}: se reemplazó \"{$nombreAnterior}\" por el nuevo turno.";
                                $reemplazadas++;
                            }
                        } else {
                            ProgramacionTurno::create([
                                'empleado_id' => $empId,
                                'turno_id'    => $turnoId,
                                'objetivo_id' => $objetivoId,
                                'fecha'       => $fecha,
                                'estado'      => 'programado',
                                'user_id'     => auth()->id(),
                            ]);
                            $guardadas++;
                        }
                    }

                    // Días NO seleccionados → Franco (solo si no existe programación ni ausencia)
                    if ($turnoFranco) {
                        // Días con ausencia activa para este empleado en el mes
                        $diasConAusencia = \App\Models\Ausencia::where('empleado_id', $empId)
                            ->where('fecha_inicio', '<=', $primeroDiaMes->copy()->endOfMonth()->toDateString())
                            ->where('fecha_fin',    '>=', $primeroDiaMes->toDateString())
                            ->where('estado', '!=', 'rechazado')
                            ->get(['fecha_inicio', 'fecha_fin'])
                            ->flatMap(function ($aus) {
                                $dias = [];
                                $cursor = Carbon::parse($aus->fecha_inicio);
                                $fin    = Carbon::parse($aus->fecha_fin);
                                while ($cursor->lte($fin)) {
                                    $dias[] = $cursor->toDateString();
                                    $cursor->addDay();
                                }
                                return $dias;
                            })
                            ->toArray();

                        foreach ($diasNoSeleccionados as $fecha) {
                            if (in_array($fecha, $diasConAusencia)) continue;

                            $existente = ProgramacionTurno::where('empleado_id', $empId)
                                ->where('fecha', $fecha)
                                ->where('estado', '!=', 'cancelado')
                                ->exists();

                            if (! $existente) {
                                ProgramacionTurno::create([
                                    'empleado_id' => $empId,
                                    'turno_id'    => $turnoFranco->id,
                                    'objetivo_id' => null,
                                    'fecha'       => $fecha,
                                    'estado'      => 'programado',
                                    'user_id'     => auth()->id(),
                                ]);
                                $francos++;
                            }
                        }
                    }
                }
            });

            foreach ($warnings as $w) {
                Notification::make()->warning()->title('Turno reemplazado')->body($w)->send();
            }

            $msg = "{$guardadas} asignación(es) nueva(s)";
            if ($francos)      $msg .= ", {$francos} franco(s) automático(s)";
            if ($reemplazadas) $msg .= ", {$reemplazadas} reemplazada(s)";
            if ($omitidas)     $msg .= ", {$omitidas} fila(s) incompleta(s) omitidas";

            Notification::make()->success()->title($msg)->send();
        } catch (\Throwable $e) {
            Log::error('Error en guardarAsignaciones', ['error' => $e->getMessage()]);
            Notification::make()->danger()->title('Error al guardar')->body($e->getMessage())->send();
        }
    }

    /**
     * Semanas del mes — semana empieza en domingo (Argentina).
     * Retorna array de arrays de 7 elementos: Carbon|null
     */
    public function getSemanasMes(): array
    {
        $primero = Carbon::create($this->anio, $this->mes, 1);
        $ultimo  = $primero->copy()->endOfMonth();
        $cursor  = $primero->copy()->startOfWeek(Carbon::SUNDAY);

        $semanas = [];
        $semana  = [];

        while ($cursor->lessThanOrEqualTo($ultimo) || count($semana) % 7 !== 0) {
            $semana[] = ($cursor->month === $this->mes) ? $cursor->copy() : null;

            if (count($semana) === 7) {
                $semanas[] = $semana;
                $semana    = [];
            }
            $cursor->addDay();
        }

        return $semanas;
    }

    /**
     * Info por fecha del mes: total empleados, horas diurnas/nocturnas acumuladas, tipos de turno.
     * Calcula franjas UNA sola vez por turno único (no por empleado) para máxima eficiencia.
     *
     * @return array<string, array{total:int, diurnas:float, nocturnas:float, tipos:string[]}>
     */
    public function getInfoMes(): array
    {
        $primero = Carbon::create($this->anio, $this->mes, 1)->toDateString();
        $ultimo  = Carbon::create($this->anio, $this->mes, 1)->endOfMonth()->toDateString();

        $programaciones = ProgramacionTurno::whereBetween('fecha', [$primero, $ultimo])
            ->where('estado', '!=', 'cancelado')
            ->with('turno')
            ->get();

        $info   = [];
        $cache  = [];   // turno_id => ['diurnas', 'nocturnas'] para no recalcular

        foreach ($programaciones as $prog) {
            $fecha = $prog->fecha instanceof Carbon
                ? $prog->fecha->toDateString()
                : substr((string) $prog->fecha, 0, 10);

            if (! isset($info[$fecha])) {
                $info[$fecha] = ['total' => 0, 'diurnas' => 0.0, 'nocturnas' => 0.0, 'tipos' => []];
            }

            $info[$fecha]['total']++;

            $turno   = $prog->turno;
            $turnoId = $prog->turno_id;

            if ($turno && $turno->hora_entrada && $turno->hora_salida) {
                if (! isset($cache[$turnoId])) {
                    $entrada = Carbon::parse($fecha . ' ' . $turno->hora_entrada);
                    $salida  = Carbon::parse($fecha . ' ' . $turno->hora_salida);
                    $cache[$turnoId] = CalculadorHorasService::calcularFranjas($entrada, $salida);
                }
                $info[$fecha]['diurnas']   += $cache[$turnoId]['diurnas'];
                $info[$fecha]['nocturnas'] += $cache[$turnoId]['nocturnas'];
            }

            $tipo = $turno?->tipo_turno;
            if ($tipo && ! in_array($tipo, $info[$fecha]['tipos'])) {
                $info[$fecha]['tipos'][] = $tipo;
            }
        }

        return $info;
    }

    /** Todos los empleados activos para los selects del formulario */
    public function getAllEmpleados(): Collection
    {
        return Empleado::where('activo', true)
            ->with('sector')
            ->orderBy('apellido')
            ->orderBy('nombre')
            ->get();
    }

    public function getTurnos(): Collection
    {
        return Turno::orderBy('nombre')->get();
    }

    public function getObjetivos(): Collection
    {
        return Objetivo::orderBy('nombre')->get();
    }

    /**
     * Devuelve las programaciones del empleado en el mes actual con turno, objetivo y horas.
     * Llamado desde Alpine via $wire.call().
     */
    public function getEmpleadoResumen(int $empId): array
    {
        $primero = Carbon::create($this->anio, $this->mes, 1)->toDateString();
        $ultimo  = Carbon::create($this->anio, $this->mes, 1)->endOfMonth()->toDateString();

        $progs = ProgramacionTurno::where('empleado_id', $empId)
            ->whereBetween('fecha', [$primero, $ultimo])
            ->where('estado', '!=', 'cancelado')
            ->with(['turno', 'objetivo'])
            ->orderBy('fecha')
            ->get();

        $totalDiurnas   = 0.0;
        $totalNocturnas = 0.0;
        $objetivosMap   = [];
        $dias           = [];

        foreach ($progs as $prog) {
            $turno    = $prog->turno;
            $diurnas  = 0.0;
            $nocturnas = 0.0;

            if ($turno && $turno->hora_entrada && $turno->hora_salida) {
                $fecha   = Carbon::parse($prog->fecha->toDateString());
                $entrada = Carbon::parse($fecha->toDateString() . ' ' . $turno->hora_entrada);
                $salida  = Carbon::parse($fecha->toDateString() . ' ' . $turno->hora_salida);
                $franjas = CalculadorHorasService::calcularFranjas($entrada, $salida);
                $diurnas   = $franjas['diurnas'];
                $nocturnas = $franjas['nocturnas'];
            }

            $totalDiurnas   += $diurnas;
            $totalNocturnas += $nocturnas;

            if ($prog->objetivo_id && $prog->objetivo) {
                $objetivosMap[$prog->objetivo_id] = $prog->objetivo->nombre;
            }

            $dias[] = [
                'fecha'    => $prog->fecha->format('d/m'),
                'turno'    => $turno ? (($turno->abreviatura ?? '') ?: substr($turno->nombre, 0, 6)) : '—',
                'objetivo' => $prog->objetivo?->nombre ?? '—',
                'diurnas'  => $diurnas  > 0 ? round($diurnas,  1) : null,
                'nocturnas'=> $nocturnas > 0 ? round($nocturnas, 1) : null,
                'estado'   => $prog->estado,
            ];
        }

        return [
            'total'      => count($dias),
            'diurnas'    => round($totalDiurnas,   1),
            'nocturnas'  => round($totalNocturnas, 1),
            'objetivos'  => array_values($objetivosMap),
            'dias'       => $dias,
        ];
    }

    public function esFeriado(string $fecha): bool
    {
        return FeriadoService::esFeriado(Carbon::parse($fecha));
    }

    /**
     * Asigna el mismo turno a TODOS los empleados en TODOS los días seleccionados.
     */
    public function asignarTurnoATodos(string|int|null $turnoId): void
    {
        $turnoId = ($turnoId !== '' && $turnoId !== null) ? (int) $turnoId : null;
        if (! $turnoId || empty($this->diasSeleccionados)) return;

        $empleados = Empleado::where('activo', true)->pluck('id');
        $dias      = count($this->diasSeleccionados);

        try {
            DB::transaction(function () use ($empleados, $turnoId) {
                foreach ($empleados as $empId) {
                    foreach ($this->diasSeleccionados as $fecha) {
                        $prog = ProgramacionTurno::where('empleado_id', $empId)
                            ->where('fecha', $fecha)
                            ->where('estado', '!=', 'cancelado')
                            ->first();

                        if ($prog) {
                            $prog->update(['turno_id' => $turnoId, 'user_id' => auth()->id()]);
                        } else {
                            ProgramacionTurno::create([
                                'empleado_id' => $empId,
                                'turno_id'    => $turnoId,
                                'fecha'       => $fecha,
                                'estado'      => 'programado',
                                'user_id'     => auth()->id(),
                            ]);
                        }
                    }
                }
            });

            Notification::make()->success()
                ->title("{$empleados->count()} empleados × {$dias} día(s) asignados")
                ->send();
        } catch (\Throwable $e) {
            Log::error('Error en asignarTurnoATodos', ['error' => $e->getMessage()]);
            Notification::make()->danger()->title('Error al asignar turnos')->body($e->getMessage())->send();
        }
    }
}
