<x-filament-panels::page>
<style>
.do-topbar   { display:flex; align-items:center; gap:12px; margin-bottom:1.1rem; flex-wrap:wrap; }
.do-sel      { flex:1; min-width:220px; border:1px solid var(--border-color); border-radius:.5rem; padding:8px 10px; font-size:.88rem; background:var(--bg-card); color:var(--text-primary); }
.do-sel:focus{ outline:none; box-shadow:0 0 0 2px var(--border-focus); }
.do-nav      { display:flex; align-items:center; gap:8px; flex-shrink:0; }
.do-mes      { font-size:1rem; font-weight:700; color:var(--text-primary); min-width:140px; text-align:center; }
/* Card objetivo */
.do-card     { border-radius:.65rem; border:1px solid var(--border-color); background:var(--bg-card); padding:13px 18px; margin-bottom:1rem; display:flex; flex-wrap:wrap; gap:12px; align-items:center; }
.do-card-name{ font-size:1.05rem; font-weight:700; color:var(--color-primary); }
.do-badge    { display:inline-flex; align-items:center; padding:2px 9px; border-radius:999px; background:rgba(59, 130, 246, 0.15); color:#2563eb; font-size:.76rem; font-weight:600; }
/* Stats globales */
.do-stats    { display:grid; grid-template-columns:repeat(auto-fit,minmax(100px,1fr)); gap:8px; margin-bottom:1rem; }
.do-stat     { border-radius:.6rem; border:1px solid var(--border-color); background:var(--bg-card); padding:10px 12px; text-align:center; }
.do-stat-val { font-size:1.25rem; font-weight:700; color:var(--text-primary); line-height:1.1; }
.do-stat-lbl { font-size:.65rem; color:var(--text-muted); text-transform:uppercase; font-weight:600; margin-top:2px; }
.do-stat.blue  { border-color:rgba(59, 130, 246, 0.3); background:rgba(59, 130, 246, 0.08); }
.do-stat.green { border-color:rgba(34, 197, 94, 0.3); background:rgba(34, 197, 94, 0.08); }
.do-stat.red   { border-color:rgba(239, 68, 68, 0.3); background:rgba(239, 68, 68, 0.08); }
.do-stat.amber { border-color:rgba(245, 158, 11, 0.3); background:rgba(245, 158, 11, 0.08); }
/* Tabla empleados */
.do-table    { width:100%; border-collapse:collapse; font-size:.82rem; }
.do-table th { padding:7px 12px; text-align:left; font-size:.67rem; text-transform:uppercase; color:var(--text-muted); font-weight:700; background:var(--bg-header); border-bottom:2px solid var(--border-light); white-space:nowrap; }
.do-table td { padding:7px 12px; border-top:1px solid var(--border-light); vertical-align:middle; color:var(--text-secondary); }
.do-table tr:hover td { background:var(--bg-hover); }
.do-table tr.fer-emp td { background:rgba(239, 68, 68, 0.08); }
.badge       { display:inline-flex; align-items:center; gap:3px; padding:2px 8px; border-radius:999px; font-size:.72rem; font-weight:600; }
.badge-prog  { background:rgba(59, 130, 246, 0.15); color:#2563eb; }
.badge-aplic { background:rgba(34, 197, 94, 0.15); color:#16a34a; }
.badge-fer   { background:rgba(239, 68, 68, 0.15); color:#c2410c; }
.badge-red   { background:rgba(239, 68, 68, 0.15); color:#dc2626; }
.dark .badge-prog  { background:rgba(59, 130, 246, 0.2); color:#93c5fd; }
.dark .badge-aplic { background:rgba(34, 197, 94, 0.2); color:#86efac; }
.dark .badge-fer   { background:rgba(239, 68, 68, 0.2); color:#fca5a5; }
.dark .badge-red   { background:rgba(239, 68, 68, 0.2); color:#fca5a5; }
</style>

@php
    $meses         = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    $objetivos     = $this->getObjetivos();
    $objetivoActual= $this->getObjetivoActual();
    $empleados     = $this->getEmpleadosActuales();
    $filasPorEmp   = $this->getFilasPorEmpleado($empleados);

    // Resumen global del objetivo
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
@endphp

{{-- ── BARRA SUPERIOR ── --}}
<div class="do-topbar">
    <select class="do-sel" wire:model.live="objetivoId">
        <option value="">— Seleccionar Objetivo —</option>
        @foreach($objetivos as $obj)
            <option value="{{ $obj->id }}">{{ $obj->nombre }}{{ $obj->codigoObjetivo ? ' ('.$obj->codigoObjetivo.')' : '' }}</option>
        @endforeach
    </select>

    <div class="do-nav">
        <x-filament::button wire:click="mesAnterior" icon="heroicon-o-chevron-left" color="gray" size="sm">‹</x-filament::button>
        <span class="do-mes">{{ $meses[$mes] }} {{ $anio }}</span>
        <x-filament::button wire:click="mesSiguiente" icon="heroicon-o-chevron-right" icon-position="after" color="gray" size="sm">›</x-filament::button>
    </div>
</div>

@if(! $objetivoActual)
    <div style="text-align:center;padding:3rem;color:#9ca3af;border:1px dashed #e5e7eb;border-radius:.75rem;">
        <div style="font-size:2rem;margin-bottom:.5rem;">🏢</div>
        Seleccione un objetivo para ver el detalle de turnos y exportar el Excel.
    </div>

@else
    {{-- ── INFO OBJETIVO ── --}}
    <div class="do-card">
        <div>
            <div class="do-card-name">{{ strtoupper($objetivoActual->nombre) }}</div>
            <div style="margin-top:5px;display:flex;flex-wrap:wrap;gap:6px;">
                @if($objetivoActual->codigoObjetivo)
                    <span class="do-badge">Cód. {{ $objetivoActual->codigoObjetivo }}</span>
                @endif
                @if($objetivoActual->empresa)
                    <span class="do-badge" style="background:#d1fae5;color:#065f46;">{{ $objetivoActual->empresa }}</span>
                @endif
                @if($objetivoActual->localidad)
                    <span class="do-badge" style="background:#f3f4f6;color:#374151;">{{ $objetivoActual->localidad }}</span>
                @endif
                <span class="do-badge" style="background:#e0e7ff;color:#3730a3;">{{ $empleados->count() }} empleado(s)</span>
            </div>
        </div>
        <div style="margin-left:auto;font-size:.78rem;color:#6b7280;">{{ $meses[$mes] }} {{ $anio }}</div>
    </div>

    {{-- ── STATS GLOBALES ── --}}
    @if($empleados->isNotEmpty())
    <div class="do-stats">
        <div class="do-stat blue">
            <div class="do-stat-val">{{ $empleados->count() }}</div>
            <div class="do-stat-lbl">Empleados</div>
        </div>
        <div class="do-stat green">
            <div class="do-stat-val">{{ number_format($totalHoras, 1) }}</div>
            <div class="do-stat-lbl">Hs. Reales</div>
        </div>
        @if($diasFeriado > 0)
        <div class="do-stat red">
            <div class="do-stat-val" style="color:#dc2626;">{{ number_format($horasPagadas, 1) }}</div>
            <div class="do-stat-lbl">Hs. Pagadas</div>
        </div>
        @endif
        <div class="do-stat amber">
            <div class="do-stat-val">{{ $diasFeriado }}</div>
            <div class="do-stat-lbl">Jornadas Feriado</div>
        </div>
        <div class="do-stat green" style="border-color:#bbf7d0;">
            <div class="do-stat-val">{{ $diasAplicado }}</div>
            <div class="do-stat-lbl">Aplicadas</div>
        </div>
        <div class="do-stat" style="border-color:#e5e7eb;">
            <div class="do-stat-val">{{ $totalDias }}</div>
            <div class="do-stat-lbl">Total Jornadas</div>
        </div>
    </div>
    @endif

    {{-- ── TABLA DE EMPLEADOS ── --}}
    @if($empleados->isEmpty())
        <div style="text-align:center;padding:2rem;color:#9ca3af;border:1px solid #e5e7eb;border-radius:.75rem;">
            No hay empleados activos asignados a este objetivo.
        </div>
    @else
        <div style="border-radius:.7rem;border:1px solid #e5e7eb;overflow:hidden;">
            <table class="do-table">
                <thead>
                    <tr>
                        <th>Legajo</th>
                        <th>Empleado</th>
                        <th>Sector</th>
                        <th>Turno Base</th>
                        <th style="text-align:center;">Días Prog.</th>
                        <th style="text-align:right;">Hs. Reales</th>
                        <th style="text-align:right;">Hs. Pagadas</th>
                        <th style="text-align:center;">Feriados</th>
                        <th style="text-align:center;">Aplicadas</th>
                        <th style="text-align:center;">Último turno</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($empleados as $emp)
                        @php
                            $filas  = $filasPorEmp[$emp->id] ?? [];
                            $res    = $this->getResumenEmpleado($filas);
                            $ultimo = collect($filas)->last();
                        @endphp
                        <tr class="{{ $res['diasFeriado'] > 0 ? 'fer-emp' : '' }}">
                            <td style="font-family:monospace;color:#6b7280;">{{ $emp->legajo }}</td>
                            <td style="font-weight:600;">{{ strtoupper($emp->apellido) }}, {{ $emp->nombre }}</td>
                            <td style="font-size:.78rem;color:#6b7280;">{{ $emp->sector?->nombre ?? '—' }}</td>
                            <td>
                                @if($emp->turno)
                                    <span style="
                                        display:inline-flex;align-items:center;gap:3px;
                                        padding:2px 8px;border-radius:999px;font-size:.72rem;font-weight:600;
                                        {{ $emp->turno->color ? "background-color:{$emp->turno->color}20;color:{$emp->turno->color};" : 'background:#f3f4f6;color:#374151;' }}
                                    ">
                                        {{ $emp->turno->abreviatura ?? $emp->turno->nombre }}
                                    </span>
                                @else
                                    <span style="color:#d1d5db;">—</span>
                                @endif
                            </td>
                            <td style="text-align:center;font-weight:600;">
                                {{ $res['dias'] ?: '—' }}
                            </td>
                            <td style="text-align:right;font-family:monospace;font-weight:600;color:#0369a1;">
                                {{ $res['dias'] > 0 ? number_format($res['totalHoras'], 1) : '—' }}
                            </td>
                            <td style="text-align:right;font-family:monospace;font-weight:700;">
                                @if($res['diasFeriado'] > 0)
                                    <span style="color:#dc2626;">{{ number_format($res['horasPagadas'], 1) }}</span>
                                @elseif($res['dias'] > 0)
                                    <span style="color:#374151;">{{ number_format($res['totalHoras'], 1) }}</span>
                                @else
                                    <span style="color:#d1d5db;">—</span>
                                @endif
                            </td>
                            <td style="text-align:center;">
                                @if($res['diasFeriado'] > 0)
                                    <span class="badge badge-fer">★ {{ $res['diasFeriado'] }} ×2</span>
                                @else
                                    <span style="color:#d1d5db;font-size:.75rem;">—</span>
                                @endif
                            </td>
                            <td style="text-align:center;">
                                @if($res['diasAplicado'] > 0)
                                    <span class="badge badge-aplic">{{ $res['diasAplicado'] }}</span>
                                @else
                                    <span style="color:#d1d5db;font-size:.75rem;">0</span>
                                @endif
                            </td>
                            <td style="text-align:center;">
                                @if($ultimo)
                                    @php $ult = $ultimo['turno']; @endphp
                                    <span style="font-size:.78rem;color:#374151;">
                                        {{ $ultimo['fecha']->format('d/m') }}
                                        @if($ult) · {{ substr($ult->hora_entrada,0,5) }}–{{ substr($ult->hora_salida,0,5) }} @endif
                                    </span>
                                @else
                                    <span style="color:#d1d5db;font-size:.75rem;">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background:#f9fafb;font-weight:700;border-top:2px solid #e5e7eb;">
                        <td colspan="4" style="padding:8px 12px;font-size:.8rem;color:#374151;">TOTALES</td>
                        <td style="text-align:center;padding:8px 12px;font-family:monospace;">{{ $totalDias }}</td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:#0369a1;">{{ number_format($totalHoras, 1) }}</td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:{{ $diasFeriado > 0 ? '#dc2626' : '#374151' }};">
                            {{ number_format($horasPagadas, 1) }}
                        </td>
                        <td style="text-align:center;padding:8px 12px;color:#c2410c;font-size:.8rem;">{{ $diasFeriado }} fer.</td>
                        <td style="text-align:center;padding:8px 12px;color:#15803d;font-size:.8rem;">{{ $diasAplicado }} aplic.</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p style="margin-top:.6rem;font-size:.72rem;color:#9ca3af;">
            ★ Las horas pagadas de feriados incluyen recargo ×2. Use el botón <b>Exportar Excel</b> para obtener la grilla en el formato BASE.xlsx.
        </p>
    @endif
@endif

</x-filament-panels::page>
