<?php

namespace App\Filament\Pages;

use App\Models\Ausencia;
use App\Models\Fichada;
use App\Models\ProgramacionTurno;
use App\Services\FeriadoService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AplicarProgramacionesPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-bolt';
    protected static string|\UnitEnum|null   $navigationGroup = 'Administración';
    protected static ?int                    $navigationSort  = 20;
    protected static ?string                 $title           = 'Aplicar Programaciones';
    protected string                         $view            = 'filament.pages.aplicar-programaciones';

    public string $fase       = 'seleccion';
    public string $fechaDesde = '';
    public string $fechaHasta = '';
    public array  $preview    = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public function mount(): void
    {
        $this->fechaDesde = Carbon::now()->startOfMonth()->toDateString();
        $this->fechaHasta = Carbon::now()->toDateString();
    }

    public function verPreview(): void
    {
        $desde = Carbon::parse($this->fechaDesde)->startOfDay();
        $hasta = Carbon::parse($this->fechaHasta)->endOfDay();

        if ($desde->gt($hasta)) {
            Notification::make()->danger()->title('La fecha desde debe ser anterior a la fecha hasta')->send();
            return;
        }

        if ($hasta->toDateString() > now()->toDateString()) {
            Notification::make()->warning()->title('Solo se pueden aplicar fechas pasadas o del día de hoy')->send();
            return;
        }

        $conHoras = ProgramacionTurno::with(['empleado.sector', 'turno'])
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->where(fn ($q) => $q
                ->whereHas('turno', fn ($q2) => $q2->whereNotNull('hora_entrada')->whereNotNull('hora_salida'))
                ->orWhere(fn ($q2) => $q2->whereNotNull('hora_entrada_custom')->whereNotNull('hora_salida_custom'))
            );

        $programadas = (clone $conHoras)->where('estado', 'programado')->get();

        $huerfanas = (clone $conHoras)
            ->where('estado', 'aplicado')
            ->whereNotExists(fn ($q) => $q->from('fichadas')
                ->whereColumn('fichadas.empleado_id', 'programacion_turnos.empleado_id')
                ->whereColumn('fichadas.fecha', 'programacion_turnos.fecha')
                ->where('fichadas.estado_registro', 'activo')
                ->whereRaw('fichadas.hora_entrada = COALESCE(programacion_turnos.hora_entrada_custom, (SELECT hora_entrada FROM turnos WHERE id = programacion_turnos.turno_id))')
            )
            ->get();

        $programaciones = $programadas->merge($huerfanas)->sortBy(['fecha', 'empleado_id'])->values();

        $empIds  = $programaciones->pluck('empleado_id')->unique()->values()->toArray();
        $fechMin = $desde->toDateString();
        $fechMax = $hasta->toDateString();

        $ausencias = Ausencia::where('estado', 'aprobado')
            ->where('fecha_fin', '>=', $fechMin)
            ->where('fecha_inicio', '<=', $fechMax)
            ->whereIn('empleado_id', $empIds)
            ->get()
            ->groupBy('empleado_id')
            ->map(function ($items) {
                $dias = [];
                foreach ($items as $a) {
                    $cur = Carbon::parse($a->fecha_inicio);
                    $fin = Carbon::parse($a->fecha_fin);
                    while ($cur->lte($fin)) {
                        $dias[$cur->toDateString()] = true;
                        $cur->addDay();
                    }
                }
                return $dias;
            });

        // Key by empleado+fecha+hora_entrada so each shift has its own fichada check
        $fichadas = Fichada::where('estado_registro', 'activo')
            ->whereBetween('fecha', [$fechMin, $fechMax])
            ->whereIn('empleado_id', $empIds)
            ->get()
            ->keyBy(fn ($f) => $f->empleado_id . '_' . (
                $f->fecha instanceof Carbon
                    ? $f->fecha->toDateString()
                    : substr((string) $f->fecha, 0, 10)
            ) . '_' . substr((string) $f->hora_entrada, 0, 5));

        $diasSemana = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];

        $rows = [];
        foreach ($programaciones as $prog) {
            $fechaStr = $prog->fecha instanceof Carbon
                ? $prog->fecha->toDateString()
                : substr((string) $prog->fecha, 0, 10);

            $horaEntEfectiva = $prog->hora_entrada_custom ?? $prog->turno?->hora_entrada;
            $horaSalEfectiva = $prog->hora_salida_custom  ?? $prog->turno?->hora_salida;

            $tieneAusencia = isset($ausencias[$prog->empleado_id][$fechaStr]);
            $tieneFichada  = isset($fichadas[$prog->empleado_id . '_' . $fechaStr . '_' . substr((string) $horaEntEfectiva, 0, 5)]);

            if ($tieneAusencia) {
                $accion = 'ausencia';
            } elseif ($tieneFichada) {
                $accion = 'ya_tiene';
            } elseif ($prog->estado === 'aplicado') {
                $accion = 'huerfana'; // aplicado pero sin fichada
            } else {
                $accion = 'nueva';
            }

            $rows[] = [
                'prog_id'       => $prog->id,
                'empleado_id'   => $prog->empleado_id,
                'legajo'        => $prog->empleado?->legajo ?? '—',
                'nombre'        => strtoupper($prog->empleado?->apellido ?? '') . ', ' . ($prog->empleado?->nombre ?? ''),
                'sector'        => $prog->empleado?->sector?->nombre ?? '—',
                'fecha'         => $fechaStr,
                'dia'           => $diasSemana[Carbon::parse($fechaStr)->dayOfWeek],
                'turno'         => $prog->turno?->nombre ?? '—',
                'hora_entrada'  => $horaEntEfectiva ? substr($horaEntEfectiva, 0, 5) : '—',
                'hora_salida'   => $horaSalEfectiva  ? substr($horaSalEfectiva,  0, 5) : '—',
                'accion'        => $accion,
            ];
        }

        $this->preview = $rows;
        $this->fase    = 'preview';
    }

    public function ejecutar(): void
    {
        $nuevas   = 0;
        $omitidas = 0;
        $errores  = 0;
        $userId   = auth()->id();

        $progIds = collect($this->preview)
            ->whereIn('accion', ['nueva', 'ya_tiene', 'huerfana'])
            ->pluck('prog_id')
            ->toArray();

        if (empty($progIds)) {
            Notification::make()->info()->title('No hay programaciones para procesar')->send();
            return;
        }

        $programaciones = ProgramacionTurno::with('turno')
            ->whereIn('id', $progIds)
            ->get();

        foreach ($programaciones as $prog) {
            $horaEntrada = $prog->hora_entrada_custom ?? $prog->turno?->hora_entrada;
            $horaSalida  = $prog->hora_salida_custom  ?? $prog->turno?->hora_salida;

            if (! $horaEntrada || ! $horaSalida) {
                $omitidas++;
                continue;
            }

            $fechaStr = $prog->fecha instanceof Carbon
                ? $prog->fecha->toDateString()
                : substr((string) $prog->fecha, 0, 10);

            $yaExiste = Fichada::where('empleado_id', $prog->empleado_id)
                ->where('fecha', $fechaStr)
                ->where('hora_entrada', $horaEntrada)
                ->where('estado_registro', 'activo')
                ->exists();

            if ($yaExiste) {
                $prog->update(['estado' => 'aplicado']);
                $omitidas++;
                continue;
            }

            try {
                DB::transaction(function () use ($prog, $fechaStr, $userId, $horaEntrada, $horaSalida) {
                    Fichada::create([
                        'empleado_id'     => $prog->empleado_id,
                        'fecha'           => $fechaStr,
                        'hora_entrada'    => $horaEntrada,
                        'hora_salida'     => $horaSalida,
                        'estado'          => 'normal',
                        'estado_registro' => 'activo',
                        'justificado'     => false,
                        'observacion'     => $prog->observacion
                            ? $prog->observacion . ' [aplicado ' . now()->format('d/m/Y H:i') . ']'
                            : 'Aplicado manualmente: ' . now()->format('d/m/Y H:i'),
                    ]);
                    $prog->update(['estado' => 'aplicado']);
                });
                $nuevas++;
            } catch (\Throwable $e) {
                $errores++;
                Log::error('AplicarProgramacionesPage error', [
                    'prog_id' => $prog->id,
                    'error'   => $e->getMessage(),
                ]);
            }
        }

        $msg = "Fichadas creadas: {$nuevas}. Omitidas: {$omitidas}.";
        if ($errores > 0) $msg .= " Errores: {$errores} (ver log).";

        Notification::make()->success()->title('Aplicación completada')->body($msg)->send();

        $this->fase    = 'seleccion';
        $this->preview = [];
    }

    public function volver(): void
    {
        $this->fase    = 'seleccion';
        $this->preview = [];
    }

    public function totalNuevas(): int
    {
        return collect($this->preview)->where('accion', 'nueva')->count();
    }

    public function totalHuerfanas(): int
    {
        return collect($this->preview)->where('accion', 'huerfana')->count();
    }

    public function totalYaTiene(): int
    {
        return collect($this->preview)->where('accion', 'ya_tiene')->count();
    }

    public function totalAusencia(): int
    {
        return collect($this->preview)->where('accion', 'ausencia')->count();
    }
}
