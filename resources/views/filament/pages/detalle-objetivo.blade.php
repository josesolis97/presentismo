<x-filament-panels::page>

@php
    $meses         = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    $objetivos     = $this->getObjetivos();
    $objetivoActual= $this->getObjetivoActual();
    $empleados     = $this->getEmpleadosActuales();
    $filasPorEmp   = $this->getFilasPorEmpleado($empleados);

    $totalDias     = 0;
    $totalHoras    = 0.0;
    $horasPagadas  = 0.0;
    $diasFeriado   = 0;
    $diasAplicado  = 0;
    foreach ($filasPorEmp as $filas) {
        $r = $this->getResumenEmpleado($filas);
        $totalDias    += $r['dias'];
        $totalHoras   += $r['totalHoras'];
        $horasPagadas += $r['horasPagadas'];
        $diasFeriado  += $r['diasFeriado'];
        $diasAplicado += $r['diasAplicado'];
    }

    $hhMM = function(float $h): string {
        if ($h <= 0) return '—';
        $m = (int) round($h * 60);
        return sprintf('%d:%02d', intdiv($m, 60), $m % 60);
    };
@endphp

{{-- ── BARRA SUPERIOR ── --}}
<div class="detail-topbar">
    <select class="detail-sel" wire:model.live="objetivoId">
        <option value="">— Seleccionar Objetivo —</option>
        @foreach($objetivos as $obj)
            <option value="{{ $obj->id }}">{{ $obj->nombre }}{{ $obj->codigoObjetivo ? ' ('.$obj->codigoObjetivo.')' : '' }}</option>
        @endforeach
    </select>

    <div class="detail-nav">
        <x-filament::button wire:click="mesAnterior" icon="heroicon-o-chevron-left" color="gray" size="sm">‹</x-filament::button>
        <span class="detail-mes">{{ $meses[$mes] }} {{ $anio }}</span>
        <x-filament::button wire:click="mesSiguiente" icon="heroicon-o-chevron-right" icon-position="after" color="gray" size="sm">›</x-filament::button>
    </div>
</div>

@if(! $objetivoActual)
    <div style="text-align:center;padding:3rem;color:var(--text-placeholder);border:1px dashed var(--border-color);border-radius:.75rem;background:var(--bg-card)">
        <div style="font-size:2rem;margin-bottom:.5rem;">🏢</div>
        Seleccione un objetivo para ver el detalle de turnos y exportar el Excel.
    </div>

@else
    {{-- ── INFO OBJETIVO ── --}}
    <div class="detail-info-card">
        <div>
            <div class="detail-info-name">{{ strtoupper($objetivoActual->nombre) }}</div>
            <div style="margin-top:5px;display:flex;flex-wrap:wrap;gap:6px;">
                @if($objetivoActual->codigoObjetivo)
                    <span class="badge badge-info">Cód. {{ $objetivoActual->codigoObjetivo }}</span>
                @endif
                @if($objetivoActual->empresa)
                    <span class="badge badge-success">{{ $objetivoActual->empresa }}</span>
                @endif
                @if($objetivoActual->localidad)
                    <span class="badge badge-gray">{{ $objetivoActual->localidad }}</span>
                @endif
                <span class="badge badge-purple">{{ $empleados->count() }} empleado(s)</span>
            </div>
        </div>
        <div style="margin-left:auto;font-size:.78rem;color:var(--text-muted)">{{ $meses[$mes] }} {{ $anio }}</div>
    </div>

    {{-- ── STATS GLOBALES ── --}}
    @if($empleados->isNotEmpty())
    <div class="stats-grid-auto">
        <div class="stat-card sm accent-blue">
            <div class="stat-value">{{ $empleados->count() }}</div>
            <div class="stat-label">Empleados</div>
        </div>
        <div class="stat-card sm accent-green">
            <div class="stat-value">{{ $hhMM($totalHoras) }}</div>
            <div class="stat-label">Hs. Reales</div>
        </div>
        @if($diasFeriado > 0)
        <div class="stat-card sm accent-red">
            <div class="stat-value" style="color:var(--color-danger)">{{ $hhMM($horasPagadas) }}</div>
            <div class="stat-label">Hs. Pagadas</div>
        </div>
        @endif
        <div class="stat-card sm accent-amber">
            <div class="stat-value">{{ $diasFeriado }}</div>
            <div class="stat-label">Jornadas Feriado</div>
        </div>
        <div class="stat-card sm accent-green">
            <div class="stat-value">{{ $diasAplicado }}</div>
            <div class="stat-label">Aplicadas</div>
        </div>
        <div class="stat-card sm">
            <div class="stat-value">{{ $totalDias }}</div>
            <div class="stat-label">Total Jornadas</div>
        </div>
    </div>
    @endif

    {{-- ── TABLA DE EMPLEADOS ── --}}
    @if($empleados->isEmpty())
        <div style="text-align:center;padding:2rem;color:var(--text-placeholder);border:1px solid var(--border-color);border-radius:.75rem;background:var(--bg-card)">
            No hay empleados activos asignados a este objetivo.
        </div>
    @else
        <div style="border-radius:.7rem;border:1px solid var(--border-color);overflow-x:auto;background:var(--bg-card)">
            <table class="data-table subtle" style="min-width:580px;">
                <thead>
                    <tr>
                        <th>Legajo</th>
                        <th>Empleado</th>
                        <th>Sector</th>
                        <th>Turno Base</th>
                        <th class="center">Días Prog.</th>
                        <th class="right">Hs. Reales</th>
                        <th class="right">Hs. Pagadas</th>
                        <th class="center">Feriados</th>
                        <th class="center">Aplicadas</th>
                        <th class="center">Último turno</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($empleados as $emp)
                        @php
                            $filas  = $filasPorEmp[$emp->id] ?? [];
                            $res    = $this->getResumenEmpleado($filas);
                            $ultimo = collect($filas)->last();
                        @endphp
                        <tr class="{{ $res['diasFeriado'] > 0 ? 'row-feriado' : '' }}">
                            <td style="font-family:monospace;color:var(--text-muted)">{{ $emp->legajo }}</td>
                            <td style="font-weight:600">{{ strtoupper($emp->apellido) }}, {{ $emp->nombre }}</td>
                            <td style="font-size:.78rem;color:var(--text-muted)">{{ $emp->sector?->nombre ?? '—' }}</td>
                            <td>
                                @if($emp->turno)
                                    <span style="
                                        display:inline-flex;align-items:center;gap:3px;
                                        padding:2px 8px;border-radius:999px;font-size:.72rem;font-weight:600;
                                        {{ $emp->turno->color ? "background-color:{$emp->turno->color}20;color:{$emp->turno->color};" : 'background:var(--bg-header);color:var(--text-secondary);' }}
                                    ">
                                        {{ $emp->turno->abreviatura ?? $emp->turno->nombre }}
                                    </span>
                                @else
                                    <span style="color:var(--border-color)">—</span>
                                @endif
                            </td>
                            <td class="center" style="font-weight:600">
                                {{ $res['dias'] ?: '—' }}
                            </td>
                            <td class="right" style="font-family:monospace;font-weight:600;color:var(--color-info)">
                                {{ $res['dias'] > 0 ? $hhMM($res['totalHoras']) : '—' }}
                            </td>
                            <td class="right" style="font-family:monospace;font-weight:700">
                                @if($res['diasFeriado'] > 0)
                                    <span style="color:var(--color-danger)">{{ $hhMM($res['horasPagadas']) }}</span>
                                @elseif($res['dias'] > 0)
                                    <span style="color:var(--text-secondary)">{{ $hhMM($res['totalHoras']) }}</span>
                                @else
                                    <span style="color:var(--border-color)">—</span>
                                @endif
                            </td>
                            <td class="center">
                                @if($res['diasFeriado'] > 0)
                                    <span class="badge badge-danger">★ {{ $res['diasFeriado'] }} ×2</span>
                                @else
                                    <span style="color:var(--border-color);font-size:.75rem">—</span>
                                @endif
                            </td>
                            <td class="center">
                                @if($res['diasAplicado'] > 0)
                                    <span class="badge badge-success">{{ $res['diasAplicado'] }}</span>
                                @else
                                    <span style="color:var(--border-color);font-size:.75rem">0</span>
                                @endif
                            </td>
                            <td class="center">
                                @if($ultimo)
                                    @php $ult = $ultimo['turno']; @endphp
                                    <span style="font-size:.78rem;color:var(--text-secondary)">
                                        <span style="text-transform:capitalize;color:var(--text-muted);">{{ $ultimo['fecha']->locale('es')->isoFormat('ddd') }}</span>
                                        {{ $ultimo['fecha']->format('d/m') }}
                                        @if($ult) · {{ substr($ult->hora_entrada,0,5) }}–{{ substr($ult->hora_salida,0,5) }} @endif
                                    </span>
                                @else
                                    <span style="color:var(--border-color);font-size:.75rem">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background:var(--bg-header);font-weight:700;border-top:2px solid var(--border-color);">
                        <td colspan="4" style="padding:8px 12px;font-size:.8rem;color:var(--text-secondary)">TOTALES</td>
                        <td class="center" style="padding:8px 12px;font-family:monospace">{{ $totalDias }}</td>
                        <td class="right" style="padding:8px 12px;font-family:monospace;color:var(--color-info)">{{ $hhMM($totalHoras) }}</td>
                        <td class="right" style="padding:8px 12px;font-family:monospace;color:{{ $diasFeriado > 0 ? 'var(--color-danger)' : 'var(--text-secondary)' }}">
                            {{ $hhMM($horasPagadas) }}
                        </td>
                        <td class="center" style="padding:8px 12px;color:var(--color-danger);font-size:.8rem">{{ $diasFeriado }} fer.</td>
                        <td class="center" style="padding:8px 12px;color:var(--color-success);font-size:.8rem">{{ $diasAplicado }} aplic.</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p style="margin-top:.6rem;font-size:.72rem;color:var(--text-placeholder)">
            ★ Las horas pagadas de feriados incluyen recargo ×2. Use el botón <b>Exportar Excel</b> para obtener la grilla en el formato BASE.xlsx.
        </p>
    @endif
@endif

</x-filament-panels::page>
