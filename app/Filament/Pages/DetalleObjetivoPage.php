<?php

namespace App\Filament\Pages;

use App\Exports\TurnosGridExport;
use App\Models\Empleado;
use App\Models\Objetivo;
use App\Models\ProgramacionTurno;
use App\Services\CalculadorHorasService;
use App\Services\FeriadoService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Illuminate\Support\Collection;


class DetalleObjetivoPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-building-office-2';
    protected static string|\UnitEnum|null   $navigationGroup = 'Turnos';
    protected static ?int                    $navigationSort  = 3;
    protected static ?string                 $title           = 'Detalle por Objetivo';
    protected string                         $view            = 'filament.pages.detalle-objetivo';

    public ?int $objetivoId = null;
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
                ->visible(fn () => $this->objetivoId !== null)
                ->action(function () {
                    $objetivo = Objetivo::find($this->objetivoId);
                    if (! $objetivo) return;

                    $empleados = $this->getEmpleadosActuales();
                    $titulo    = strtoupper($objetivo->nombre);
                    $meses     = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
                                  'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
                    $filename  = "turnos_obj_{$objetivo->codigoObjetivo}_{$this->mes}_{$this->anio}.xlsx";

                    return (new TurnosGridExport($empleados, $this->mes, $this->anio, $titulo, $this->objetivoId))
                        ->download($filename);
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

    public function getObjetivos(): Collection
    {
        return Objetivo::orderBy('nombre')->get();
    }

    public function getObjetivoActual(): ?Objetivo
    {
        if (! $this->objetivoId) return null;
        return Objetivo::find($this->objetivoId);
    }

    /** Empleados activos asignados al objetivo (via pivot), independientemente de sus programaciones. */
    public function getEmpleadosActuales(): Collection
    {
        if (! $this->objetivoId) return collect();

        return Empleado::where('activo', true)
            ->whereHas('objetivos', fn ($q) => $q->where('objetivos.id', $this->objetivoId))
            ->with(['sector', 'cargo', 'turno'])
            ->orderBy('apellido')
            ->orderBy('nombre')
            ->get();
    }

    /**
     * Para cada empleado retorna sus programaciones del mes (con horas pagadas).
     * Retorna array indexado por empleado_id → array de filas por día.
     */
    public function getFilasPorEmpleado(Collection $empleados): array
    {
        if ($empleados->isEmpty()) return [];

        $primero = Carbon::create($this->anio, $this->mes, 1)->toDateString();
        $ultimo  = Carbon::create($this->anio, $this->mes, 1)->endOfMonth()->toDateString();
        $empIds  = $empleados->pluck('id')->toArray();

        $progs = ProgramacionTurno::whereIn('empleado_id', $empIds)
            ->whereBetween('fecha', [$primero, $ultimo])
            ->where('estado', '!=', 'cancelado')
            ->where('objetivo_id', $this->objetivoId)
            ->with('turno')
            ->orderBy('fecha')
            ->get()
            ->groupBy('empleado_id');

        $resultado = [];

        foreach ($empleados as $emp) {
            $empProgs = $progs->get($emp->id, collect());
            $filas    = [];

            foreach ($empProgs as $prog) {
                $fecha = Carbon::parse($prog->fecha);
                $turno = $prog->turno;
                $esFer = FeriadoService::esFeriado($fecha);

                $franjas = ['diurnas' => null, 'nocturnas' => null, 'total' => null];
                if ($turno && $turno->hora_entrada && $turno->hora_salida) {
                    $entrada = Carbon::parse($fecha->toDateString() . ' ' . $turno->hora_entrada);
                    $salida  = Carbon::parse($fecha->toDateString() . ' ' . $turno->hora_salida);
                    $franjas = CalculadorHorasService::calcularFranjas($entrada, $salida);
                }

                $franjasPagadas = ($esFer && $franjas['total'] !== null)
                    ? [
                        'diurnas'   => round($franjas['diurnas']   * 2, 2),
                        'nocturnas' => round($franjas['nocturnas'] * 2, 2),
                        'total'     => round($franjas['total']     * 2, 2),
                    ]
                    : $franjas;

                $filas[] = [
                    'prog'           => $prog,
                    'fecha'          => $fecha,
                    'turno'          => $turno,
                    'esFer'          => $esFer,
                    'franjas'        => $franjas,
                    'franjasPagadas' => $franjasPagadas,
                ];
            }

            $resultado[$emp->id] = $filas;
        }

        return $resultado;
    }

    /** Resumen totales para un empleado a partir de sus filas. */
    public function getResumenEmpleado(array $filas): array
    {
        $totalHoras   = 0.0;
        $horasPagadas = 0.0;
        $diasFeriado  = 0;
        $diasAplicado = 0;

        foreach ($filas as $f) {
            if ($f['franjas']['total'] !== null) {
                $totalHoras   += $f['franjas']['total'];
                $horasPagadas += $f['franjasPagadas']['total'];
            }
            if ($f['esFer'])                       $diasFeriado++;
            if ($f['prog']->estado === 'aplicado') $diasAplicado++;
        }

        return [
            'dias'         => count($filas),
            'totalHoras'   => round($totalHoras, 1),
            'horasPagadas' => round($horasPagadas, 1),
            'diasFeriado'  => $diasFeriado,
            'diasAplicado' => $diasAplicado,
        ];
    }
}
