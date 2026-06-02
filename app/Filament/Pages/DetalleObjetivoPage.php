<?php

namespace App\Filament\Pages;

use App\Exports\TurnosGridExport;
use App\Models\Empleado;
use App\Models\Feriado;
use App\Models\Objetivo;
use App\Models\ProgramacionTurno;
use App\Services\CalculadorHorasService;
use App\Services\FeriadoService;
use App\Services\FrancoService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;


class DetalleObjetivoPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon  = 'heroicon-o-building-office-2';
    protected static string|\UnitEnum|null   $navigationGroup = 'Turnos';
    protected static ?int                    $navigationSort  = 3;
    protected static ?string                 $title           = 'Detalle por Objetivo';
    protected string                         $view            = 'filament.pages.detalle-objetivo';

    public ?int    $objetivoId         = null;
    public int     $mes;
    public int     $anio;

    // Estado de la action multi-fase
    public string  $copiaFase          = 'seleccion'; // 'seleccion' | 'preview'
    public array   $copiaParams        = [];
    public array   $copiaPreview       = [];
    public bool    $copiaHayConflictos = false;
    public array   $copiaFeriados      = []; // ['2026-06' => [['fecha'=>'20/06/2026','nombre'=>'...'], ...]]

    public function mount(): void
    {
        $this->mes  = now()->month;
        $this->anio = now()->year;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('copiarTurnos')
                ->label('Copiar Turnos')
                ->icon('heroicon-o-document-duplicate')
                ->color('primary')
                ->visible(fn () => $this->objetivoId !== null)
                ->modalHeading(fn () => $this->copiaFase === 'preview' ? 'Vista previa de la copia' : 'Copiar turnos')
                ->modalSubmitActionLabel(fn () => $this->copiaFase === 'preview' ? 'Ejecutar copia' : 'Ver vista previa →')
                ->mountUsing(function () {
                    // Siempre resetea al abrir el modal
                    $this->copiaFase          = 'seleccion';
                    $this->copiaParams        = [];
                    $this->copiaPreview       = [];
                    $this->copiaHayConflictos = false;
                    $this->copiaFeriados      = [];
                })
                ->form([
                    // ── Fase 1: selección ──────────────────────────────────────
                    Placeholder::make('origen_info')
                        ->label('Mes origen (patrón a copiar)')
                        ->content(fn () => new HtmlString(
                            '<strong>' . Carbon::create($this->anio, $this->mes, 1)
                                ->locale('es')
                                ->isoFormat('MMMM YYYY') . '</strong>'
                        ))
                        ->hidden(fn () => $this->copiaFase === 'preview'),

                    Select::make('mes_desde')
                        ->label('Copiar hacia (primer mes destino)')
                        ->options(fn () => $this->getMesesOpciones('from_current'))
                        ->default(fn () => Carbon::create($this->anio, $this->mes, 1)->addMonth()->format('Y-m'))
                        ->required()
                        ->hidden(fn () => $this->copiaFase === 'preview'),

                    Select::make('mes_hasta')
                        ->label('Hasta el mes (inclusive)')
                        ->options(fn () => $this->getMesesOpciones('from_current'))
                        ->default(fn () => Carbon::create($this->anio, $this->mes, 1)->addMonth()->format('Y-m'))
                        ->required()
                        ->hidden(fn () => $this->copiaFase === 'preview'),

                    Radio::make('seleccion')
                        ->label('Empleados a copiar')
                        ->options([
                            'todos'      => 'Todos los empleados del objetivo',
                            'individual' => 'Seleccionar empleados',
                        ])
                        ->default('todos')
                        ->live()
                        ->required()
                        ->hidden(fn () => $this->copiaFase === 'preview'),

                    CheckboxList::make('empleados_ids')
                        ->label('Empleados')
                        ->options(fn () => $this->getEmpleadosActuales()
                            ->mapWithKeys(fn ($e) => [(string) $e->id => strtoupper($e->apellido).', '.$e->nombre])
                            ->toArray())
                        ->columns(2)
                        ->hidden(fn (Get $get) => $get('seleccion') !== 'individual' || $this->copiaFase !== 'seleccion')
                        ->required(fn (Get $get) => $get('seleccion') === 'individual' && $this->copiaFase === 'seleccion'),

                    // ── Fase 2: preview ────────────────────────────────────────
                    Placeholder::make('tabla_preview')
                        ->label('Detalle por empleado y mes')
                        ->content(fn () => $this->getHtmlPreview())
                        ->hidden(fn () => $this->copiaFase === 'seleccion'),

                    Radio::make('incluir_feriados')
                        ->label('¿Qué hacer con los feriados?')
                        ->options([
                            'si' => 'Incluir — copiar también los días feriados',
                            'no' => 'Omitir — no programar turnos en días feriados',
                        ])
                        ->default('si')
                        ->required()
                        ->hidden(fn () => $this->copiaFase === 'seleccion' || empty($this->copiaFeriados)),

                    Radio::make('modo')
                        ->label('¿Qué hacer con los conflictos?')
                        ->options([
                            'saltar'     => 'Saltar — mantener las programaciones existentes',
                            'reemplazar' => 'Reemplazar — cancelar las existentes y copiar las nuevas (solo mismo objetivo)',
                        ])
                        ->default('saltar')
                        ->required()
                        ->hidden(fn () => $this->copiaFase === 'seleccion' || ! $this->copiaHayConflictos),
                ])
                ->action(function (array $data) {
                    try {
                        if ($this->copiaFase === 'seleccion') {
                            $this->copiaParams        = $data;
                            $preview                  = $this->generarPreview($data);
                            $this->copiaPreview       = $preview;
                            $this->copiaHayConflictos = $preview['hay_conflictos'];
                            $this->copiaFase          = 'preview';

                            throw new Halt();
                        }

                        $this->ejecutarCopia(
                            $this->copiaParams,
                            $data['modo']             ?? 'saltar',
                            $data['incluir_feriados'] ?? 'si',
                        );

                        $this->copiaFase          = 'seleccion';
                        $this->copiaParams        = [];
                        $this->copiaPreview       = [];
                        $this->copiaHayConflictos = false;
                        $this->copiaFeriados      = [];

                    } catch (Halt $e) {
                        throw $e;
                    } catch (\Throwable $e) {
                        \Log::error('[CopiarTurnos] ERROR: ' . $e->getMessage(), [
                            'file'  => $e->getFile(),
                            'line'  => $e->getLine(),
                        ]);
                        throw $e;
                    }
                }),

            Action::make('exportar')
                ->label('Exportar Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn () => $this->objetivoId !== null)
                ->action(function () {
                    $objetivo = Objetivo::find($this->objetivoId);
                    if (! $objetivo) return;

                    $empleados = $this->getEmpleadosActuales();
                    $filename  = "turnos_obj_{$objetivo->codigoObjetivo}_{$this->mes}_{$this->anio}.xlsx";

                    return (new TurnosGridExport($empleados, $this->mes, $this->anio, strtoupper($objetivo->nombre), $this->objetivoId))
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

    // ──────────────────────────────────────────
    // Copia de turnos
    // ──────────────────────────────────────────

    protected function getMesesOpciones(string $direction = 'future'): array
    {
        $nombres = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
                    'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
        $base    = Carbon::create($this->anio, $this->mes, 1);
        $options = [];

        if ($direction === 'past') {
            for ($i = 12; $i >= 1; $i--) {
                $d = $base->copy()->subMonths($i);
                $options[$d->format('Y-m')] = $nombres[$d->month] . ' ' . $d->year;
            }
            $options[$base->format('Y-m')] = $nombres[$base->month] . ' ' . $base->year;
        } elseif ($direction === 'from_current') {
            $options[$base->format('Y-m')] = $nombres[$base->month] . ' ' . $base->year;
            for ($i = 1; $i <= 12; $i++) {
                $d = $base->copy()->addMonths($i);
                $options[$d->format('Y-m')] = $nombres[$d->month] . ' ' . $d->year;
            }
        } else {
            for ($i = 1; $i <= 12; $i++) {
                $d = $base->copy()->addMonths($i);
                $options[$d->format('Y-m')] = $nombres[$d->month] . ' ' . $d->year;
            }
        }

        return $options;
    }

    protected function getMesesEnRango(string $desde, string $hasta): array
    {
        $cursor = Carbon::createFromFormat('Y-m-d', $desde . '-01');
        $fin    = Carbon::createFromFormat('Y-m-d', $hasta . '-01');
        $meses  = [];

        while ($cursor->lte($fin)) {
            $meses[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        return $meses;
    }

    protected function getFeriadosEnMeses(array $mesesDestino): array
    {
        $result = [];

        foreach ($mesesDestino as $mesStr) {
            [$anio, $mes] = explode('-', $mesStr);
            $cursor = Carbon::create((int) $anio, (int) $mes, 1);
            $fin    = $cursor->copy()->endOfMonth();

            $feriados = Feriado::where('activo', true)
                ->whereBetween('fecha', [$cursor->toDateString(), $fin->toDateString()])
                ->orderBy('fecha')
                ->get()
                ->map(fn ($f) => [
                    'fecha_raw' => $f->fecha->toDateString(),
                    'fecha'     => ucfirst($f->fecha->locale('es')->isoFormat('ddd D/MM/YYYY')),
                    'nombre'    => $f->nombre,
                ])
                ->toArray();

            if (! empty($feriados)) {
                $result[$mesStr] = $feriados;
            }
        }

        return $result;
    }

    protected function resolverEmpleadoIds(array $data): array
    {
        if (($data['seleccion'] ?? 'todos') === 'todos') {
            return $this->getEmpleadosActuales()->pluck('id')->toArray();
        }

        return $data['empleados_ids'] ?? [];
    }

    protected function generarPreview(array $data): array
    {
        $empIds       = $this->resolverEmpleadoIds($data);
        $mesesLabel   = $this->getMesesOpciones('from_current');
        $mesesDestino = $this->getMesesEnRango($data['mes_desde'], $data['mes_hasta']);

        // Detectar feriados en los meses destino
        $this->copiaFeriados = $this->getFeriadosEnMeses($mesesDestino);

        // Fechas feriadas en un set para lookup rápido
        $fechasFeriado = collect($this->copiaFeriados)
            ->flatten(1)
            ->pluck('fecha_raw')
            ->flip()
            ->toArray();

        $primeroOrigen = Carbon::create($this->anio, $this->mes, 1)->toDateString();
        $ultimoOrigen  = Carbon::create($this->anio, $this->mes, 1)->endOfMonth()->toDateString();

        $progsOrigen = ProgramacionTurno::whereIn('empleado_id', $empIds)
            ->whereBetween('fecha', [$primeroOrigen, $ultimoOrigen])
            ->where('estado', '!=', 'cancelado')
            ->where('objetivo_id', $this->objetivoId)
            ->with('empleado')
            ->get();

        $patron     = [];
        $nombresEmp = [];

        foreach ($progsOrigen as $prog) {
            $dow                              = Carbon::parse($prog->fecha)->dayOfWeek;
            $patron[$prog->empleado_id][$dow] = $prog->turno_id;

            if (! isset($nombresEmp[$prog->empleado_id]) && $prog->empleado) {
                $nombresEmp[$prog->empleado_id] = strtoupper($prog->empleado->apellido) . ', ' . $prog->empleado->nombre;
            }
        }

        $filas         = [];
        $hayConflictos = false;

        foreach ($mesesDestino as $mesStr) {
            [$anio, $mes] = explode('-', $mesStr);
            $cursor       = Carbon::create((int) $anio, (int) $mes, 1);
            $fin          = $cursor->copy()->endOfMonth();

            $existentes = ProgramacionTurno::whereIn('empleado_id', array_keys($patron))
                ->whereBetween('fecha', [$cursor->toDateString(), $fin->toDateString()])
                ->where('estado', '!=', 'cancelado')
                ->get()
                ->keyBy(fn ($p) => $p->empleado_id . '_' . Carbon::parse($p->fecha)->toDateString());

            foreach ($patron as $empId => $diasTurnos) {
                $diasNuevos   = 0;
                $diasFeriado  = 0;
                $confMismoObj = 0;
                $confOtroObj  = 0;

                $dia = $cursor->copy();
                while ($dia->lte($fin)) {
                    if (isset($diasTurnos[$dia->dayOfWeek])) {
                        $key    = $empId . '_' . $dia->toDateString();
                        $existe = $existentes->get($key);
                        $esFer  = isset($fechasFeriado[$dia->toDateString()]);

                        if ($existe) {
                            $existe->objetivo_id == $this->objetivoId
                                ? $confMismoObj++
                                : $confOtroObj++;
                            $hayConflictos = true;
                        } else {
                            $diasNuevos++;
                            if ($esFer) $diasFeriado++;
                        }
                    }
                    $dia->addDay();
                }

                if ($diasNuevos > 0 || $confMismoObj > 0 || $confOtroObj > 0) {
                    $filas[] = [
                        'empleado_id'     => $empId,
                        'empleado_nombre' => $nombresEmp[$empId] ?? "Empleado #{$empId}",
                        'mes_label'       => $mesesLabel[$mesStr] ?? $mesStr,
                        'dias_nuevos'     => $diasNuevos,
                        'dias_feriado'    => $diasFeriado,
                        'conf_mismo_obj'  => $confMismoObj,
                        'conf_otro_obj'   => $confOtroObj,
                    ];
                }
            }
        }

        return ['filas' => $filas, 'hay_conflictos' => $hayConflictos];
    }

    protected function getHtmlPreview(): HtmlString
    {
        $filas = $this->copiaPreview['filas'] ?? [];

        if (empty($filas)) {
            return new HtmlString(
                '<p style="color:#6b7280;padding:1rem 0;">No hay programaciones en el mes actual para copiar.</p>'
            );
        }

        $html = '';

        // ── Alerta de feriados ──────────────────────────────────────
        if (! empty($this->copiaFeriados)) {
            $totalFer = array_sum(array_map('count', $this->copiaFeriados));
            $html .= '<div style="background:#fef3c7;border:1px solid #f59e0b;border-radius:.6rem;padding:.75rem 1rem;margin-bottom:1rem;">';
            $html .= '<div style="font-weight:700;color:#92400e;margin-bottom:.4rem;">⚠ ' . $totalFer . ' feriado(s) en los meses seleccionados</div>';
            $html .= '<div style="display:flex;flex-wrap:wrap;gap:.35rem;">';
            foreach ($this->copiaFeriados as $feriados) {
                foreach ($feriados as $f) {
                    $html .= '<span style="display:inline-block;background:#fffbeb;border:1px solid #fcd34d;border-radius:999px;padding:2px 10px;font-size:.75rem;color:#92400e;">'
                           . $f['fecha'] . ' — ' . htmlspecialchars($f['nombre'])
                           . '</span>';
                }
            }
            $html .= '</div>';
            $html .= '<div style="font-size:.75rem;color:#b45309;margin-top:.5rem;">Usá la opción de abajo para decidir si incluir o saltear estos días.</div>';
            $html .= '</div>';
        }

        // ── Tabla de preview ────────────────────────────────────────
        $th = fn (string $label, string $align = 'left') =>
            "<th style='text-align:{$align};padding:6px 10px;border-bottom:2px solid #e5e7eb;
                        color:#6b7280;font-size:.7rem;text-transform:uppercase;white-space:nowrap;'>{$label}</th>";

        $html .= '<div style="overflow-x:auto;">';
        $html .= '<table style="width:100%;border-collapse:collapse;font-size:.82rem;">';
        $html .= '<thead><tr>';
        $html .= $th('Empleado');
        $html .= $th('Mes');
        $html .= $th('Días nuevos', 'center');
        if (! empty($this->copiaFeriados)) {
            $html .= $th('Feriados', 'center');
        }
        $html .= $th('Conflictos', 'center');
        $html .= '</tr></thead><tbody>';

        foreach ($filas as $f) {
            $conflictoTotal = $f['conf_mismo_obj'] + $f['conf_otro_obj'];
            $html .= '<tr>';
            $html .= "<td style='padding:6px 10px;border-bottom:1px solid #f3f4f6;font-weight:600;'>{$f['empleado_nombre']}</td>";
            $html .= "<td style='padding:6px 10px;border-bottom:1px solid #f3f4f6;color:#374151;'>{$f['mes_label']}</td>";
            $html .= "<td style='padding:6px 10px;border-bottom:1px solid #f3f4f6;text-align:center;color:#16a34a;font-weight:700;'>{$f['dias_nuevos']}</td>";

            if (! empty($this->copiaFeriados)) {
                if ($f['dias_feriado'] > 0) {
                    $html .= "<td style='padding:6px 10px;border-bottom:1px solid #f3f4f6;text-align:center;color:#d97706;font-weight:700;'>★ {$f['dias_feriado']}</td>";
                } else {
                    $html .= "<td style='padding:6px 10px;border-bottom:1px solid #f3f4f6;text-align:center;color:#d1d5db;'>—</td>";
                }
            }

            if ($conflictoTotal > 0) {
                $partes = [];
                if ($f['conf_mismo_obj'] > 0) $partes[] = "{$f['conf_mismo_obj']} mismo obj.";
                if ($f['conf_otro_obj']  > 0) $partes[] = "{$f['conf_otro_obj']} otro obj.";
                $html .= "<td style='padding:6px 10px;border-bottom:1px solid #f3f4f6;text-align:center;color:#d97706;font-weight:600;'>⚠ " . implode(', ', $partes) . "</td>";
            } else {
                $html .= "<td style='padding:6px 10px;border-bottom:1px solid #f3f4f6;text-align:center;color:#d1d5db;'>—</td>";
            }

            $html .= '</tr>';
        }

        $totalNuevos    = array_sum(array_column($filas, 'dias_nuevos'));
        $totalFeriados  = array_sum(array_column($filas, 'dias_feriado'));
        $totalConflicto = array_sum(array_column($filas, 'conf_mismo_obj'))
                        + array_sum(array_column($filas, 'conf_otro_obj'));

        $html .= "<tr style='background:#f9fafb;font-weight:700;border-top:2px solid #e5e7eb;'>";
        $html .= "<td colspan='2' style='padding:8px 10px;font-size:.8rem;'>TOTAL</td>";
        $html .= "<td style='padding:8px 10px;text-align:center;color:#16a34a;'>{$totalNuevos}</td>";
        if (! empty($this->copiaFeriados)) {
            $html .= "<td style='padding:8px 10px;text-align:center;color:#d97706;'>" . ($totalFeriados ?: '—') . "</td>";
        }
        $html .= "<td style='padding:8px 10px;text-align:center;color:#d97706;'>" . ($totalConflicto ?: '—') . "</td>";
        $html .= '</tr>';

        $html .= '</tbody></table></div>';

        return new HtmlString($html);
    }

    protected function ejecutarCopia(array $data, string $modo, string $incluirFeriados = 'si'): void
    {
        $empIds        = $this->resolverEmpleadoIds($data);
        $primeroOrigen = Carbon::create($this->anio, $this->mes, 1)->toDateString();
        $ultimoOrigen  = Carbon::create($this->anio, $this->mes, 1)->endOfMonth()->toDateString();

        $progsOrigen = ProgramacionTurno::whereIn('empleado_id', $empIds)
            ->whereBetween('fecha', [$primeroOrigen, $ultimoOrigen])
            ->where('estado', '!=', 'cancelado')
            ->where('objetivo_id', $this->objetivoId)
            ->get();

        $patron = [];
        foreach ($progsOrigen as $prog) {
            $dow                              = Carbon::parse($prog->fecha)->dayOfWeek;
            $patron[$prog->empleado_id][$dow] = $prog->turno_id;
        }

        $mesesDestino = $this->getMesesEnRango($data['mes_desde'], $data['mes_hasta']);
        $copiadas     = 0;
        $saltadas     = 0;
        $reemplazadas = 0;
        $saltadasFer  = 0;
        $francosTotal = 0;
        $userId       = auth()->id();
        $empIdsCopia  = array_keys($patron);

        foreach ($mesesDestino as $mesStr) {
            [$anio, $mes] = explode('-', $mesStr);
            $cursor       = Carbon::create((int) $anio, (int) $mes, 1);
            $fin          = $cursor->copy()->endOfMonth();

            foreach ($patron as $empId => $diasTurnos) {
                $dia = $cursor->copy();

                while ($dia->lte($fin)) {
                    $diaSemana = $dia->dayOfWeek;

                    if (! isset($diasTurnos[$diaSemana])) {
                        $dia->addDay();
                        continue;
                    }

                    $fechaDestino = $dia->toDateString();

                    // Respetar elección sobre feriados
                    if ($incluirFeriados === 'no' && FeriadoService::esFeriado($dia)) {
                        $saltadasFer++;
                        $dia->addDay();
                        continue;
                    }

                    $existe = ProgramacionTurno::where('empleado_id', $empId)
                        ->where('fecha', $fechaDestino)
                        ->where('estado', '!=', 'cancelado')
                        ->first();

                    if ($existe) {
                        if ($modo === 'saltar') {
                            $saltadas++;
                            $dia->addDay();
                            continue;
                        }

                        if ($existe->objetivo_id == $this->objetivoId) {
                            $existe->update(['estado' => 'cancelado']);
                            $reemplazadas++;
                        } else {
                            $saltadas++;
                            $dia->addDay();
                            continue;
                        }
                    }

                    ProgramacionTurno::create([
                        'empleado_id' => $empId,
                        'turno_id'    => $diasTurnos[$diaSemana],
                        'objetivo_id' => $this->objetivoId,
                        'fecha'       => $fechaDestino,
                        'estado'      => 'programado',
                        'user_id'     => $userId,
                    ]);

                    $copiadas++;
                    $dia->addDay();
                }
            }

            // Rellenar días restantes con franco para los empleados copiados
            $francosTotal += FrancoService::rellenarMes($empIdsCopia, $cursor, $userId);
        }

        $msg = "Se copiaron {$copiadas} programaciones.";
        if ($saltadasFer  > 0) $msg .= " {$saltadasFer} omitida(s) por ser feriado.";
        if ($saltadas     > 0) $msg .= " {$saltadas} omitida(s) por conflicto.";
        if ($reemplazadas > 0) $msg .= " {$reemplazadas} reemplazada(s).";
        if ($francosTotal > 0) $msg .= " {$francosTotal} franco(s) automático(s).";

        Notification::make()
            ->title('Copia completada')
            ->body($msg)
            ->success()
            ->send();
    }
}
