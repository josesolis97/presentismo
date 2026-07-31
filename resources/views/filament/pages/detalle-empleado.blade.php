<x-filament-panels::page>

@php
    $meses         = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    $todosEmpleados = $this->getEmpleados();
    $empleadoActual = $this->getEmpleadoActual();
    $filas          = $this->getFilas();
    $ausencias      = $this->getAusencias();
    $resumen        = $this->getResumen($filas, $ausencias);
    $entregas       = $this->getEntregas();
    $puedeEditar    = $this->canEdit();

    $hhMM = function(float $h): string {
        if ($h <= 0) return '—';
        $m = (int) round($h * 60);
        return sprintf('%d:%02d', intdiv($m, 60), $m % 60);
    };

    $empJson = $todosEmpleados->map(function ($e) {
        return [
            'id'     => (string) $e->id,
            'nombre' => $e->apellido.', '.$e->nombre,
            'leg'    => $e->legajo,
            'sector' => $e->sector ? $e->sector->nombre : '',
            'label'  => $e->apellido.', '.$e->nombre.' (Leg.'.$e->legajo.')',
        ];
    })->values()->toJson();
@endphp
<script>window._deEmpleados = {!! $empJson !!};</script>

<style>
/* ── Topbar ──────────────────────────────────────── */
.detail-topbar { flex-wrap: wrap; }
@media (max-width: 560px) {
    .detail-topbar { flex-direction: column; align-items: stretch; gap: .5rem; }
    .detail-nav    { justify-content: center; }
    .detail-autocmp { width: 100%; }
}

/* ── Tablet: tabla compacta ─────────────────────── */
@media (min-width: 769px) and (max-width: 1100px) {
    .de-table { font-size: .75rem; }
    .de-table th, .de-table td { padding: 5px 7px !important; }
}

/* ── Mobile: card layout ─────────────────────────── */
@media (max-width: 768px) {
    .de-table-wrap { border-radius: 0 !important; border-left: none !important; border-right: none !important; }
    .de-table      { min-width: unset !important; }
    .de-table thead { display: none; }
    .de-table, .de-table tbody { display: block; }
    .de-table tfoot { display: none; }

    .de-table tr {
        display: block;
        margin-bottom: .75rem;
        border: 1px solid #e5e7eb !important;
        border-radius: .55rem !important;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 1px 4px rgba(0,0,0,.07);
    }

    .de-table td {
        display: flex !important;
        align-items: center;
        gap: .5rem;
        padding: 6px 12px !important;
        border-bottom: 1px solid #f3f4f6 !important;
        border-left: none !important; border-right: none !important; border-top: none !important;
        text-align: left !important;
        white-space: normal !important;
        box-sizing: border-box;
        min-height: 28px;
        font-size: .82rem;
    }
    .de-table td:last-child { border-bottom: none !important; }

    .de-table td[data-label]::before {
        content: attr(data-label);
        font-weight: 700;
        color: #9ca3af;
        font-size: .67rem;
        text-transform: uppercase;
        letter-spacing: .05em;
        min-width: 68px;
        flex-shrink: 0;
    }

    /* Fecha: cabecera de la card */
    .de-table .de-td-fecha {
        background: #1e3a5f !important;
        color: #fff !important;
        font-weight: 700;
        font-size: .9rem;
        padding: 8px 12px !important;
        border-bottom: none !important;
    }
    .de-table .de-td-fecha::before { display: none !important; }

    /* Día: oculto en mobile (se lee en la cabecera) */
    .de-table .de-td-dia { display: none !important; }

    /* Botón editar: alineado a la derecha, sin label */
    .de-table td[data-label=""] {
        justify-content: flex-end;
        background: #f9fafb;
    }
    .de-table td[data-label=""]::before { display: none; }
}
</style>

<script>
function deApplyLabels() {
    document.querySelectorAll('.de-table').forEach(function(t) {
        var h = Array.from(t.querySelectorAll('thead th')).map(function(e){ return e.textContent.trim(); });
        t.querySelectorAll('tbody tr').forEach(function(tr) {
            var tds = Array.from(tr.querySelectorAll('td'));
            tds.forEach(function(td, i){ if(h[i] !== undefined) td.dataset.label = h[i]; });
            if(tds[0]) tds[0].classList.add('de-td-fecha');
            if(tds[1]) tds[1].classList.add('de-td-dia');
        });
    });
}
document.addEventListener('DOMContentLoaded', deApplyLabels);
document.addEventListener('livewire:updated',  deApplyLabels);
</script>

{{-- ── BARRA SUPERIOR: AUTOCOMPLETE + NAVEGACIÓN MES ── --}}
<div class="detail-topbar">

    {{-- Autocomplete empleado --}}
    <div
        class="detail-autocmp"
        x-data="{
            empId: $wire.entangle('empleadoId').live,
            query: '',
            open: false,
            get emps() { return window._deEmpleados || []; },
            get filtered() {
                const q = this.query.toLowerCase().trim();
                if (!q) return this.emps.slice(0, 25);
                return this.emps.filter(e => e.label.toLowerCase().includes(q)).slice(0, 25);
            },
            selectEmp(e) { this.empId = e.id; this.query = e.label; this.open = false; },
            clearEmp()   { this.empId = null; this.query = ''; this.open = false; },
            init() {
                if (this.empId) {
                    const found = this.emps.find(e => e.id === String(this.empId));
                    if (found) this.query = found.label;
                }
            }
        }"
    >
        <input
            type="text"
            x-model="query"
            @focus="open = true"
            @input="open = true; if (!query) clearEmp();"
            @blur="setTimeout(() => open = false, 180)"
            @keydown.escape="open = false"
            placeholder="Buscar empleado…"
            autocomplete="off"
            style="padding-right:34px;"
        />
        <button
            x-show="empId"
            x-cloak
            @click.prevent="clearEmp()"
            type="button"
            style="position:absolute;right:8px;top:50%;transform:translateY(-50%);border:none;background:none;color:#9ca3af;cursor:pointer;font-size:.95rem;line-height:1;"
            title="Limpiar"
        >✕</button>

        <div class="detail-drop" x-show="open && filtered.length > 0" x-cloak>
            <template x-for="e in filtered" :key="e.id">
                <div
                    class="detail-drop-item"
                    @mousedown.prevent="selectEmp(e)"
                >
                    <span x-text="e.nombre + ' (Leg.' + e.leg + ')'"></span>
                    <span
                        x-show="e.sector"
                        x-text="e.sector"
                        style="margin-left:auto;font-size:.68rem;background:#f3f4f6;color:#6b7280;padding:1px 7px;border-radius:999px;flex-shrink:0;"
                    ></span>
                </div>
            </template>
        </div>
    </div>

    {{-- Navegación mes --}}
    <div class="detail-nav">
        <x-filament::button wire:click="mesAnterior" icon="heroicon-o-chevron-left" color="gray" size="sm">‹</x-filament::button>
        <span class="detail-mes">{{ $meses[$mes] }} {{ $anio }}</span>
        <x-filament::button wire:click="mesSiguiente" icon="heroicon-o-chevron-right" icon-position="after" color="gray" size="sm">›</x-filament::button>
    </div>
</div>

@if(! $empleadoActual)
    {{-- Estado vacío --}}
    <div style="text-align:center;padding:3rem;color:var(--text-placeholder);border:1px dashed var(--border-color);border-radius:.75rem;background:var(--bg-card)">
        <div style="font-size:2rem;margin-bottom:.5rem;">👤</div>
        Seleccione un empleado para ver su detalle de turnos y horas asignadas.
    </div>

@else
    {{-- ── INFO DEL EMPLEADO ── --}}
    <div class="detail-info-card">
        <div>
            <div class="detail-info-name">{{ strtoupper($empleadoActual->apellido) }}, {{ $empleadoActual->nombre }}</div>
            <div style="margin-top:5px;display:flex;flex-wrap:wrap;gap:6px;">
                <span class="badge badge-info">Leg. {{ $empleadoActual->legajo }}</span>
                @if($empleadoActual->sector)
                    <span class="badge badge-info" style="background:#e0e7ff;color:#3730a3;">{{ $empleadoActual->sector->nombre }}</span>
                @endif
                @if($empleadoActual->cargo)
                    <span class="badge badge-info" style="background:#d1fae5;color:#065f46;">{{ $empleadoActual->cargo->nombre }}</span>
                @endif
                @if($empleadoActual->turno)
                    <span class="badge badge-info" style="background:#fef9c3;color:#713f12;">
                        Turno base: {{ $empleadoActual->turno->abreviatura ?? $empleadoActual->turno->nombre }}
                    </span>
                @endif
            </div>
        </div>
        <div style="margin-left:auto;font-size:.78rem;color:var(--text-muted)">
            {{ $meses[$mes] }} {{ $anio }}
        </div>
    </div>

    {{-- ── TARJETAS RESUMEN ── --}}
    <div class="stats-grid-auto">
        <div class="stat-card sm accent-blue">
            <div class="stat-value">{{ $resumen['totalDias'] }}</div>
            <div class="stat-label">Días Asignados</div>
        </div>
        <div class="stat-card sm accent-green">
            <div class="stat-value">{{ $hhMM($resumen['totalHoras']) }}</div>
            <div class="stat-label">Hs. Reales</div>
        </div>
        <div class="stat-card sm accent-sky">
            <div class="stat-value">{{ $hhMM($resumen['totalDiurnas']) }}</div>
            <div class="stat-label">Diurnas Reales</div>
        </div>
        <div class="stat-card sm accent-purple">
            <div class="stat-value">{{ $hhMM($resumen['totalNoct']) }}</div>
            <div class="stat-label">Noct. Reales</div>
        </div>
        <div class="stat-card sm accent-amber">
            <div class="stat-value">{{ $resumen['diasFeriado'] }}</div>
            <div class="stat-label">Días c/ Feriado</div>
        </div>
        @if($resumen['horasFeriado'] > 0)
        <div class="stat-card sm accent-red" style="border-color:#fca5a5;background:#fff1f2;">
            <div class="stat-value" style="color:#dc2626;">{{ $hhMM($resumen['horasFeriado']) }}</div>
            <div class="stat-label" style="color:#dc2626;">Hs. en Feriado</div>
        </div>
        @endif
        @if($resumen['horasFeriado'] > 0)
        <div class="stat-card sm accent-red" style="border-color:#fca5a5;background:#fff1f2;">
            <div class="stat-value" style="color:#dc2626;">{{ $hhMM($resumen['horasPagadas']) }}</div>
            <div class="stat-label" style="color:#dc2626;">Hs. Pagadas</div>
        </div>
        @endif
        <div class="stat-card sm accent-green" style="border-color:#bbf7d0;">
            <div class="stat-value">{{ $resumen['diasAplicado'] }}</div>
            <div class="stat-label">Aplicados</div>
        </div>
        @if($resumen['sinHoras'] > 0)
        <div class="stat-card sm accent-red">
            <div class="stat-value">{{ $resumen['sinHoras'] }}</div>
            <div class="stat-label">Sin horario</div>
        </div>
        @endif
    </div>

    {{-- ── AUSENCIAS / LICENCIAS / FRANCO ── --}}
    @if(count($resumen['horasPorAusencia']) > 0 || $resumen['diasFranco'] > 0)
    <div class="stats-grid-auto" style="margin-top:.375rem;">
        @foreach($resumen['horasPorAusencia'] as $austipo => $aushoras)
        @php
            $ausLabel = \App\Models\Ausencia::tipos()[$austipo] ?? $austipo;
            $isInjust = $austipo === 'ausencia_injustificada';
        @endphp
        <div class="stat-card sm" style="border-color:{{ $isInjust ? '#fca5a5' : '#fde68a' }};background:{{ $isInjust ? '#fff1f2' : '#fffbeb' }};">
            <div class="stat-value" style="color:{{ $isInjust ? '#dc2626' : '#d97706' }};">{{ $hhMM($aushoras) }}</div>
            <div class="stat-label" style="color:{{ $isInjust ? '#991b1b' : '#92400e' }};font-size:.68rem;">{{ $ausLabel }}</div>
        </div>
        @endforeach
        @if($resumen['diasFranco'] > 0)
        <div class="stat-card sm" style="border-color:#d1d5db;background:#f9fafb;">
            <div class="stat-value" style="color:#6b7280;">{{ $resumen['diasFranco'] }}</div>
            <div class="stat-label" style="color:#6b7280;">Franco</div>
        </div>
        @endif
    </div>
    @endif

    {{-- ── HORAS POR OBJETIVO ── --}}
    @if(count($resumen['horasPorObjetivo']) > 1)
    <div class="stats-grid-auto" style="margin-top:.375rem;">
        @foreach($resumen['horasPorObjetivo'] as $objData)
        <div class="stat-card sm" style="border-color:#bfdbfe;background:#eff6ff;">
            <div class="stat-value" style="color:#1d4ed8;">{{ $hhMM($objData['horas']) }}</div>
            <div class="stat-label" style="color:#1e40af;font-size:.68rem;">{{ $objData['nombre'] }}</div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- ── TABLA DE DETALLE ── --}}
    @if(empty($filas))
        <div style="text-align:center;padding:2rem;color:var(--text-placeholder);border:1px solid var(--border-color);border-radius:.75rem;background:var(--bg-card)">
            Sin asignaciones para {{ $meses[$mes] }} {{ $anio }}.
        </div>
    @else
        <div class="de-table-wrap" style="border-radius:.7rem;border:1px solid var(--border-color);overflow-x:auto;">
            <table class="de-table data-table subtle" style="min-width:620px;">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Día</th>
                        <th>Novedad</th>
                        <th>Turno</th>
                        <th>Objetivo</th>
                        <th>Entrada</th>
                        <th>Salida</th>
                        <th style="text-align:right;">Total Hs</th>
                        <th style="text-align:right;">Diurnas</th>
                        <th style="text-align:right;">Nocturnas</th>
                        <th style="text-align:right;">Hs Pagadas</th>
                        <th>Feriado</th>
                        <th>Estado</th>
                        @if($puedeEditar)<th style="width:42px;"></th>@endif
                    </tr>
                </thead>
                @php $prevFechaStr = null; @endphp
                <tbody>
                    @foreach($filas as $f)
                        @php
                            $prog          = $f['prog'];
                            $fecha         = $f['fecha'];
                            $turno         = $f['turno'];
                            $esFer         = $f['esFer'];
                            $horasFer      = $f['horasFeriado'];
                            $fr            = $f['franjas'];
                            $frPag         = $f['franjasPagadas'];
                            $diaNom        = ['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'][$fecha->dayOfWeek];
                            $esDom         = $fecha->dayOfWeek === 0;
                            $esSab         = $fecha->dayOfWeek === 6;
                            $esFerParcial  = $esFer && $fr['total'] !== null && $horasFer > 0 && $horasFer < $fr['total'];
                            $esFerTotal    = $esFer && $fr['total'] !== null && $horasFer >= $fr['total'];
                            $esPrimeroDelDia = $fecha->toDateString() !== $prevFechaStr;
                            $prevFechaStr  = $fecha->toDateString();
                        @endphp
                        <tr class="{{ $esFer ? 'row-feriado' : '' }}" style="{{ ! $esPrimeroDelDia ? 'border-top:1px dashed #e5e7eb;' : '' }}">
                            {{-- Fecha --}}
                            <td style="white-space:nowrap;font-weight:600;">
                                @if($esPrimeroDelDia)
                                    {{ $fecha->format('d/m/Y') }}
                                @else
                                    <span style="color:#d1d5db;padding-left:8px;">↳</span>
                                @endif
                            </td>

                            {{-- Día semana --}}
                            <td style="color:{{ $esDom ? '#ef4444' : ($esSab ? '#3b82f6' : '#374151') }};font-weight:600;font-size:.78rem;">
                                @if($esPrimeroDelDia){{ $diaNom }}@endif
                            </td>

                            {{-- Novedad (ausencia del día) — solo en la primera fila de cada fecha --}}
                            @php
                                $ausenciaHoy = $ausencias->first(
                                    fn($a) => $a->fecha_inicio->lte($f['fecha']) && $a->fecha_fin->gte($f['fecha'])
                                );
                                $ausColores = [
                                    'vacaciones'             => ['bg'=>'rgba(34,197,94,.15)',   'c'=>'#16a34a'],
                                    'maternidad'             => ['bg'=>'rgba(34,197,94,.15)',   'c'=>'#16a34a'],
                                    'paternidad'             => ['bg'=>'rgba(34,197,94,.15)',   'c'=>'#16a34a'],
                                    'licencia_medica'        => ['bg'=>'rgba(59,130,246,.15)',  'c'=>'#2563eb'],
                                    'ausencia_justificada'   => ['bg'=>'rgba(59,130,246,.15)',  'c'=>'#2563eb'],
                                    'examen'                 => ['bg'=>'rgba(59,130,246,.15)',  'c'=>'#2563eb'],
                                    'art'                    => ['bg'=>'rgba(239,68,68,.15)',   'c'=>'#dc2626'],
                                    'ausencia_injustificada' => ['bg'=>'rgba(239,68,68,.15)',   'c'=>'#dc2626'],
                                    'licencia_con_goce'      => ['bg'=>'rgba(79,70,229,.15)',   'c'=>'#4f46e5'],
                                    'matrimonio'             => ['bg'=>'rgba(79,70,229,.15)',   'c'=>'#4f46e5'],
                                    'licencia_sin_goce'      => ['bg'=>'rgba(245,158,11,.15)',  'c'=>'#d97706'],
                                ];
                                $ac = $ausenciaHoy ? ($ausColores[$ausenciaHoy->tipo] ?? ['bg'=>'rgba(107,114,128,.12)','c'=>'#6b7280']) : null;
                            @endphp
                            <td>
                                @if($esPrimeroDelDia && $ausenciaHoy && $ac)
                                    <span style="display:inline-flex;align-items:center;padding:2px 7px;border-radius:999px;font-size:.68rem;font-weight:600;white-space:nowrap;background:{{ $ac['bg'] }};color:{{ $ac['c'] }};">
                                        {{ $ausenciaHoy->tipo_label }}
                                    </span>
                                @endif
                                @if($prog->observacion)
                                    <span style="display:inline-block;font-size:.7rem;color:#374151;background:#f3f4f6;border:1px solid #e5e7eb;padding:1px 7px;border-radius:999px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $prog->observacion }}">
                                        {{ $prog->observacion }}
                                    </span>
                                @elseif($esPrimeroDelDia && ! $ausenciaHoy)
                                    <span style="color:#d1d5db;font-size:.75rem;">—</span>
                                @endif
                            </td>

                            {{-- Turno (badge con color) --}}
                            <td>
                                @if($turno)
                                    <span style="
                                        display:inline-flex;align-items:center;gap:4px;
                                        padding:3px 9px;border-radius:999px;font-size:.75rem;font-weight:600;
                                        {{ $turno->color
                                            ? "background-color:{$turno->color}20;color:{$turno->color};border:1px solid {$turno->color}50;"
                                            : 'background:#f3f4f6;color:#374151;border:1px solid #e5e7eb;' }}
                                    ">
                                        @if($turno->abreviatura)<b>{{ $turno->abreviatura }}</b>@endif
                                        {{ $turno->nombre }}
                                    </span>
                                @else
                                    <span style="color:#9ca3af;">—</span>
                                @endif
                            </td>

                            {{-- Objetivo --}}
                            <td style="font-size:.78rem;color:#374151;">
                                @if($prog->objetivo)
                                    <span style="display:inline-block;padding:2px 8px;border-radius:999px;background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;font-size:.72rem;font-weight:600;white-space:nowrap;">
                                        {{ $prog->objetivo->nombre }}
                                    </span>
                                @else
                                    <span style="color:#d1d5db;">—</span>
                                @endif
                            </td>

                            {{-- Entrada --}}
                            @php
                                $entradaMostrar = $prog->hora_entrada_custom ?? $turno?->hora_entrada;
                                $salidaMostrar  = $prog->hora_salida_custom  ?? $turno?->hora_salida;
                                $esCustom       = $prog->hora_entrada_custom !== null;
                            @endphp
                            <td style="font-family:monospace;color:{{ $esCustom ? '#7c3aed' : '#374151' }};" title="{{ $esCustom ? 'Horario personalizado' : '' }}">
                                {{ $entradaMostrar ? substr($entradaMostrar,0,5) : '—' }}
                                @if($esCustom)<sup style="font-size:.6rem;">✎</sup>@endif
                            </td>

                            {{-- Salida --}}
                            <td style="font-family:monospace;color:{{ $esCustom ? '#7c3aed' : '#374151' }};" title="{{ $esCustom ? 'Horario personalizado' : '' }}">
                                {{ $salidaMostrar ? substr($salidaMostrar,0,5) : '—' }}
                                @if($salidaMostrar && $entradaMostrar && $salidaMostrar <= $entradaMostrar)
                                    <span style="font-size:.6rem;color:#6b7280;" title="Cruza medianoche">+1</span>
                                @endif
                                @if($esCustom)<sup style="font-size:.6rem;">✎</sup>@endif
                            </td>

                            {{-- Total Hs (reales) --}}
                            <td style="text-align:right;font-family:monospace;">
                                @if($fr['total'] !== null)
                                    @if($esFerTotal)
                                        {{-- Turno completo en feriado: mostrar tachado --}}
                                        <span style="opacity:.5;text-decoration:line-through;font-size:.78rem;">{{ $hhMM($fr['total']) }}</span>
                                    @elseif($esFerParcial)
                                        {{-- Turno parcial feriado: mostrar total + cuántas son feriado --}}
                                        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:1px;">
                                            <span style="font-weight:600;">{{ $hhMM($fr['total']) }}</span>
                                            <span style="font-size:.63rem;color:#c2410c;background:#ffedd5;padding:0 4px;border-radius:3px;">
                                                ★ {{ $hhMM($horasFer) }} fer.
                                            </span>
                                        </div>
                                    @else
                                        <span style="font-weight:600;">{{ $hhMM($fr['total']) }}</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>

                            {{-- Diurnas (reales) --}}
                            <td style="text-align:right;font-family:monospace;color:#0369a1;">
                                @if($fr['diurnas'] !== null)
                                    @if($esFerTotal && $fr['diurnas'] > 0)
                                        <span style="opacity:.5;text-decoration:line-through;font-size:.78rem;">{{ $hhMM($fr['diurnas']) }}</span>
                                    @else
                                        {{ $hhMM($fr['diurnas']) }}
                                    @endif
                                @else
                                    —
                                @endif
                            </td>

                            {{-- Nocturnas (reales) --}}
                            <td style="text-align:right;font-family:monospace;">
                                @if($fr['nocturnas'] !== null)
                                    @if($esFerTotal && $fr['nocturnas'] > 0)
                                        <span class="badge badge-purple" style="opacity:.5;text-decoration:line-through;font-size:.78rem;">{{ $hhMM($fr['nocturnas']) }}</span>
                                    @elseif($fr['nocturnas'] > 0)
                                        <span class="badge badge-purple">{{ $hhMM($fr['nocturnas']) }}</span>
                                    @else
                                        <span style="color:#d1d5db;">0:00</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>

                            {{-- Hs. Pagadas --}}
                            <td style="text-align:right;font-family:monospace;">
                                @if($frPag['total'] !== null)
                                    @if($esFer)
                                        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:1px;">
                                            <span style="font-weight:700;color:#dc2626;">{{ $hhMM($frPag['total']) }}</span>
                                            <div style="display:flex;gap:4px;">
                                                @if($frPag['diurnas'] > 0)
                                                    <span style="font-size:.65rem;font-weight:700;color:#0369a1;background:#e0f2fe;padding:1px 4px;border-radius:3px;">☀ {{ $hhMM($frPag['diurnas']) }}</span>
                                                @endif
                                                @if($frPag['nocturnas'] > 0)
                                                    <span style="font-size:.65rem;font-weight:700;color:#6d28d9;background:#ede9fe;padding:1px 4px;border-radius:3px;">🌙 {{ $hhMM($frPag['nocturnas']) }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    @else
                                        <span style="font-weight:600;color:#374151;">{{ $hhMM($frPag['total']) }}</span>
                                    @endif
                                @else
                                    <span style="color:#d1d5db;">—</span>
                                @endif
                            </td>

                            {{-- Feriado --}}
                            <td>
                                @if($esFerTotal)
                                    <span class="badge badge-danger">★ ×2</span>
                                @elseif($esFerParcial)
                                    <span class="badge badge-danger" title="{{ $hhMM($horasFer) }} hs en feriado">
                                        ★ {{ $hhMM($horasFer) }}hs
                                    </span>
                                @else
                                    <span style="color:#d1d5db;font-size:.75rem;">—</span>
                                @endif
                            </td>

                            {{-- Estado --}}
                            <td>
                                @php $est = $prog->estado; @endphp
                                <span class="badge {{ $est === 'aplicado' ? 'badge-success' : ($est === 'cancelado' ? 'badge-danger' : 'badge-info') }}">
                                    {{ ucfirst($est) }}
                                </span>
                            </td>

                            {{-- Acción editar --}}
                            @if($puedeEditar)
                            <td style="text-align:center;padding:4px 6px;">
                                <button
                                    wire:click="abrirEdicion({{ $prog->id }})"
                                    title="Editar turno"
                                    style="border:none;background:rgba(59,130,246,.1);color:#2563eb;cursor:pointer;border-radius:.4rem;padding:4px 7px;font-size:.75rem;line-height:1;transition:background .15s;"
                                    onmouseover="this.style.background='rgba(59,130,246,.22)'"
                                    onmouseout="this.style.background='rgba(59,130,246,.1)'"
                                >✏</button>
                            </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>

                {{-- TOTALES --}}
                <tfoot>
                    <tr style="background:#f9fafb;font-weight:700;">
                        <td colspan="{{ $puedeEditar ? 8 : 7 }}" style="padding:8px 12px;color:#374151;font-size:.8rem;">
                            REALES — {{ $resumen['totalDias'] }} día(s)
                        </td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:#1f2937;">
                            {{ $hhMM($resumen['totalHoras']) }}
                        </td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:#0369a1;">
                            {{ $hhMM($resumen['totalDiurnas']) }}
                        </td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:#6d28d9;">
                            {{ $hhMM($resumen['totalNoct']) }}
                        </td>
                        <td style="padding:8px 12px;color:#9ca3af;font-size:.8rem;">—</td>
                        <td style="padding:8px 12px;color:#c2410c;font-size:.8rem;">
                            {{ $resumen['diasFeriado'] }} fer.
                        </td>
                        <td style="padding:8px 12px;color:#15803d;font-size:.8rem;">
                            {{ $resumen['diasAplicado'] }} aplic.
                        </td>
                    </tr>
                    @if($resumen['horasFeriado'] > 0)
                    <tr style="background:#fff1f2;font-weight:700;border-top:2px solid #fca5a5;">
                        <td colspan="{{ $puedeEditar ? 8 : 7 }}" style="padding:8px 12px;color:#dc2626;font-size:.8rem;">
                            PAGADO (incl. ×2 feriados)
                        </td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:#dc2626;">
                            {{ $hhMM($resumen['horasPagadas']) }}
                        </td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:#0369a1;">
                            {{ $hhMM($resumen['diurnasPagadas']) }}
                        </td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:#6d28d9;">
                            {{ $hhMM($resumen['noctPagadas']) }}
                        </td>
                        <td style="padding:8px 12px;font-size:.8rem;color:#dc2626;font-weight:800;">×2</td>
                        <td colspan="2" style="padding:8px 12px;color:#dc2626;font-size:.75rem;">
                            {{ $hhMM($resumen['horasFeriado']) }} hs feriado
                        </td>
                    </tr>
                    @endif
                </tfoot>
            </table>
        </div>
    @endif

    {{-- ── AUSENCIAS Y LICENCIAS DEL MES ── --}}
    @if($ausencias->isNotEmpty())
    <div style="margin-top:1.75rem;">
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:var(--text-muted);letter-spacing:.06em;margin-bottom:.6rem;display:flex;align-items:center;gap:8px;">
            <span>Ausencias y Licencias — {{ $meses[$mes] }} {{ $anio }}</span>
            <span style="background:rgba(239,68,68,.12);color:#dc2626;padding:1px 8px;border-radius:999px;font-size:.68rem;">{{ $ausencias->count() }} registro(s)</span>
        </div>
        <div style="border-radius:.7rem;border:1px solid var(--border-color);overflow-x:auto;">
            <table class="data-table subtle" style="min-width:620px;">
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Desde</th>
                        <th>Hasta</th>
                        <th style="text-align:center;">Días</th>
                        <th>Estado</th>
                        <th>Motivo / Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ausencias as $aus)
                    @php
                        $ausColMap = [
                            'vacaciones'             => ['bg'=>'rgba(34,197,94,.15)',   'c'=>'#16a34a'],
                            'maternidad'             => ['bg'=>'rgba(34,197,94,.15)',   'c'=>'#16a34a'],
                            'paternidad'             => ['bg'=>'rgba(34,197,94,.15)',   'c'=>'#16a34a'],
                            'licencia_medica'        => ['bg'=>'rgba(59,130,246,.15)',  'c'=>'#2563eb'],
                            'ausencia_justificada'   => ['bg'=>'rgba(59,130,246,.15)',  'c'=>'#2563eb'],
                            'examen'                 => ['bg'=>'rgba(59,130,246,.15)',  'c'=>'#2563eb'],
                            'art'                    => ['bg'=>'rgba(239,68,68,.15)',   'c'=>'#dc2626'],
                            'ausencia_injustificada' => ['bg'=>'rgba(239,68,68,.15)',   'c'=>'#dc2626'],
                            'licencia_con_goce'      => ['bg'=>'rgba(79,70,229,.15)',   'c'=>'#4f46e5'],
                            'matrimonio'             => ['bg'=>'rgba(79,70,229,.15)',   'c'=>'#4f46e5'],
                            'licencia_sin_goce'      => ['bg'=>'rgba(245,158,11,.15)',  'c'=>'#d97706'],
                        ];
                        $tipoCol = $ausColMap[$aus->tipo] ?? ['bg'=>'rgba(107,114,128,.12)','c'=>'#6b7280'];
                        $estCol  = match($aus->estado) {
                            'aprobado'  => ['bg'=>'rgba(34,197,94,.15)',  'c'=>'#16a34a'],
                            'rechazado' => ['bg'=>'rgba(239,68,68,.15)', 'c'=>'#dc2626'],
                            default     => ['bg'=>'rgba(245,158,11,.15)','c'=>'#d97706'],
                        };
                    @endphp
                    <tr>
                        <td>
                            <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:.72rem;font-weight:600;white-space:nowrap;background:{{ $tipoCol['bg'] }};color:{{ $tipoCol['c'] }};">
                                {{ $aus->tipo_label }}
                            </span>
                        </td>
                        <td style="white-space:nowrap;font-weight:600;font-size:.82rem;">
                            <span style="font-size:.7rem;color:var(--text-muted);text-transform:capitalize;">{{ $aus->fecha_inicio->locale('es')->isoFormat('ddd') }}</span>
                            {{ $aus->fecha_inicio->format('d/m/Y') }}
                        </td>
                        <td style="white-space:nowrap;font-size:.82rem;">
                            <span style="font-size:.7rem;color:var(--text-muted);text-transform:capitalize;">{{ $aus->fecha_fin->locale('es')->isoFormat('ddd') }}</span>
                            {{ $aus->fecha_fin->format('d/m/Y') }}
                        </td>
                        <td style="text-align:center;">
                            <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:.72rem;font-weight:600;background:rgba(107,114,128,.1);color:#374151;">
                                {{ $aus->dias ?? '—' }} d
                            </span>
                        </td>
                        <td>
                            <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:.72rem;font-weight:600;background:{{ $estCol['bg'] }};color:{{ $estCol['c'] }};">
                                {{ ucfirst($aus->estado) }}
                            </span>
                        </td>
                        <td style="font-size:.78rem;color:#6b7280;max-width:260px;">
                            {{ $aus->motivo ? \Illuminate\Support\Str::limit($aus->motivo, 70) : '—' }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- ── MODAL EDICIÓN DE TURNO ── --}}
    @if($puedeEditar && $editandoId)
    <div
        style="position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.45);display:flex;align-items:center;justify-content:center;"
        wire:click.self="cerrarEdicion"
    >
        <div style="background:var(--bg-card,#fff);border-radius:.75rem;padding:1.5rem;width:min(500px,92vw);box-shadow:0 24px 64px rgba(0,0,0,.25);border:1px solid var(--border-color,#e5e7eb);">

            {{-- Header --}}
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;">
                <div>
                    <div style="font-size:1rem;font-weight:700;color:var(--text-primary,#111827);">Editar Turno</div>
                    <div style="font-size:.74rem;color:var(--text-muted,#9ca3af);margin-top:2px;">
                        @php $progEdit = \App\Models\ProgramacionTurno::find($editandoId); @endphp
                        @if($progEdit?->fecha)
                            <span style="text-transform:capitalize;">{{ $progEdit->fecha->locale('es')->isoFormat('ddd') }}</span>
                            {{ $progEdit->fecha->format('d/m/Y') }} ·
                        @endif
                        {{ $empleadoActual?->apellido }}, {{ $empleadoActual?->nombre }}
                    </div>
                </div>
                <button wire:click="cerrarEdicion" style="border:none;background:none;cursor:pointer;color:#9ca3af;font-size:1.25rem;line-height:1;padding:4px;">✕</button>
            </div>

            {{-- Turno --}}
            <div style="margin-bottom:1rem;">
                <label style="display:block;font-size:.78rem;font-weight:600;color:var(--text-muted,#6b7280);margin-bottom:5px;">Turno</label>
                <select wire:model="editTurnoId" style="width:100%;border:1px solid var(--border-color,#e5e7eb);border-radius:.45rem;padding:8px 10px;font-size:.87rem;background:var(--bg-card,#fff);color:var(--text-primary,#111827);outline:none;">
                    <option value="">— Sin turno —</option>
                    @foreach($this->getTurnos() as $t)
                        <option value="{{ $t->id }}">
                            {{ $t->nombre }}
                            @if($t->abreviatura) ({{ $t->abreviatura }}) @endif
                            · {{ $t->hora_entrada ? substr($t->hora_entrada,0,5) : '—' }}/{{ $t->hora_salida ? substr($t->hora_salida,0,5) : '—' }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Horario custom --}}
            <div style="margin-bottom:1rem;">
                <label style="display:block;font-size:.78rem;font-weight:600;color:var(--text-muted,#6b7280);margin-bottom:5px;">
                    Horario personalizado
                    <span style="font-weight:400;font-size:.72rem;margin-left:4px;">(sobreescribe la hora del turno)</span>
                </label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;">
                    <div>
                        <label style="display:block;font-size:.7rem;color:#9ca3af;margin-bottom:3px;">Entrada</label>
                        <input
                            type="time"
                            wire:model="editHoraEntradaCustom"
                            style="width:100%;border:1px solid var(--border-color,#e5e7eb);border-radius:.45rem;padding:8px 10px;font-size:.87rem;background:var(--bg-card,#fff);color:var(--text-primary,#111827);outline:none;box-sizing:border-box;"
                        >
                    </div>
                    <div>
                        <label style="display:block;font-size:.7rem;color:#9ca3af;margin-bottom:3px;">Salida</label>
                        <input
                            type="time"
                            wire:model="editHoraSalidaCustom"
                            style="width:100%;border:1px solid var(--border-color,#e5e7eb);border-radius:.45rem;padding:8px 10px;font-size:.87rem;background:var(--bg-card,#fff);color:var(--text-primary,#111827);outline:none;box-sizing:border-box;"
                        >
                    </div>
                </div>
            </div>

            {{-- Objetivo --}}
            <div style="margin-bottom:1rem;">
                <label style="display:block;font-size:.78rem;font-weight:600;color:var(--text-muted,#6b7280);margin-bottom:5px;">Objetivo</label>
                <select wire:model="editObjetivoId" style="width:100%;border:1px solid var(--border-color,#e5e7eb);border-radius:.45rem;padding:8px 10px;font-size:.87rem;background:var(--bg-card,#fff);color:var(--text-primary,#111827);outline:none;">
                    <option value="">— Sin objetivo —</option>
                    @foreach($this->getObjetivos() as $o)
                        <option value="{{ $o->id }}">{{ $o->nombre }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Estado --}}
            <div style="margin-bottom:1rem;">
                <label style="display:block;font-size:.78rem;font-weight:600;color:var(--text-muted,#6b7280);margin-bottom:5px;">Estado</label>
                <select wire:model="editEstado" style="width:100%;border:1px solid var(--border-color,#e5e7eb);border-radius:.45rem;padding:8px 10px;font-size:.87rem;background:var(--bg-card,#fff);color:var(--text-primary,#111827);outline:none;">
                    <option value="programado">Programado</option>
                    <option value="aplicado">Aplicado</option>
                    <option value="cancelado">Cancelado</option>
                </select>
            </div>

            {{-- Observación --}}
            <div style="margin-bottom:1rem;">
                <label style="display:block;font-size:.78rem;font-weight:600;color:var(--text-muted,#6b7280);margin-bottom:5px;">Observación</label>
                <input
                    type="text"
                    wire:model="editObservacion"
                    placeholder="Opcional…"
                    style="width:100%;border:1px solid var(--border-color,#e5e7eb);border-radius:.45rem;padding:8px 10px;font-size:.87rem;background:var(--bg-card,#fff);color:var(--text-primary,#111827);outline:none;box-sizing:border-box;"
                >
            </div>

            {{-- Ausencia --}}
            <div style="border:1px solid {{ $editAusenciaId ? '#fde68a' : 'var(--border-color,#e5e7eb)' }};border-radius:.5rem;padding:.85rem 1rem;margin-bottom:1.5rem;background:{{ $editAusenciaId ? '#fefce8' : 'transparent' }};">

                {{-- Banner si ya existe una ausencia: muestra info + botón para eliminar --}}
                @if($editAusenciaId && !$editAusenciaRegistrar)
                <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.65rem;flex-wrap:wrap;justify-content:space-between;">
                    <div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;">
                        <span style="font-size:.78rem;">⚠️</span>
                        <span style="font-size:.78rem;font-weight:600;color:#92400e;">
                            Ausencia registrada:
                            <strong>{{ \App\Models\Ausencia::tipos()[$editAusenciaTipo] ?? $editAusenciaTipo }}</strong>
                            ({{ \Carbon\Carbon::parse($editAusenciaFechaInicio)->format('d/m') }}@if($editAusenciaFechaInicio !== $editAusenciaFechaFin) – {{ \Carbon\Carbon::parse($editAusenciaFechaFin)->format('d/m') }}@endif)
                        </span>
                    </div>
                    <button
                        wire:click="quitarAusencia"
                        wire:confirm="¿Eliminar esta ausencia y volver al horario normal?"
                        style="border:1px solid #fca5a5;background:#fff1f2;color:#dc2626;border-radius:.35rem;padding:3px 10px;font-size:.72rem;font-weight:600;cursor:pointer;white-space:nowrap;">
                        ✕ Quitar ausencia
                    </button>
                </div>
                @endif

                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.83rem;font-weight:600;color:var(--text-primary,#111827);">
                    <input type="checkbox" wire:model.live="editAusenciaRegistrar" style="width:15px;height:15px;cursor:pointer;">
                    {{ $editAusenciaId ? 'Modificar ausencia existente' : 'Registrar ausencia para este día' }}
                </label>

                @if($editAusenciaRegistrar)
                <div style="margin-top:.85rem;display:flex;flex-direction:column;gap:.7rem;">

                    <div>
                        <label style="display:block;font-size:.72rem;font-weight:600;color:var(--text-muted,#6b7280);margin-bottom:4px;">Tipo de ausencia</label>
                        <select wire:model="editAusenciaTipo" style="width:100%;border:1px solid var(--border-color,#e5e7eb);border-radius:.45rem;padding:7px 10px;font-size:.84rem;background:var(--bg-card,#fff);color:var(--text-primary,#111827);outline:none;">
                            @foreach(\App\Models\Ausencia::tipos() as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;">
                        <div>
                            <label style="display:block;font-size:.72rem;font-weight:600;color:var(--text-muted,#6b7280);margin-bottom:4px;">Desde</label>
                            <input type="date" wire:model="editAusenciaFechaInicio"
                                style="width:100%;border:1px solid var(--border-color,#e5e7eb);border-radius:.45rem;padding:7px 10px;font-size:.84rem;background:var(--bg-card,#fff);color:var(--text-primary,#111827);outline:none;box-sizing:border-box;">
                        </div>
                        <div>
                            <label style="display:block;font-size:.72rem;font-weight:600;color:var(--text-muted,#6b7280);margin-bottom:4px;">Hasta</label>
                            <input type="date" wire:model="editAusenciaFechaFin"
                                style="width:100%;border:1px solid var(--border-color,#e5e7eb);border-radius:.45rem;padding:7px 10px;font-size:.84rem;background:var(--bg-card,#fff);color:var(--text-primary,#111827);outline:none;box-sizing:border-box;">
                        </div>
                    </div>

                    <div>
                        <label style="display:block;font-size:.72rem;font-weight:600;color:var(--text-muted,#6b7280);margin-bottom:4px;">Motivo <span style="font-weight:400;">(opcional)</span></label>
                        <input type="text" wire:model="editAusenciaMotivo" placeholder="Ej: certificado médico N° 123…"
                            style="width:100%;border:1px solid var(--border-color,#e5e7eb);border-radius:.45rem;padding:7px 10px;font-size:.84rem;background:var(--bg-card,#fff);color:var(--text-primary,#111827);outline:none;box-sizing:border-box;">
                    </div>

                </div>
                @endif
            </div>

            {{-- Acciones --}}
            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button
                    wire:click="cerrarEdicion"
                    style="padding:8px 20px;border:1px solid var(--border-color,#e5e7eb);border-radius:.45rem;background:transparent;color:var(--text-secondary,#374151);cursor:pointer;font-size:.85rem;font-weight:500;"
                >Cancelar</button>
                <button
                    wire:click="guardarTurno"
                    wire:loading.attr="disabled"
                    wire:loading.class="opacity-50"
                    style="padding:8px 20px;border:none;border-radius:.45rem;background:#2563eb;color:#fff;cursor:pointer;font-size:.85rem;font-weight:600;"
                >
                    <span wire:loading.remove wire:target="guardarTurno">Guardar</span>
                    <span wire:loading wire:target="guardarTurno">Guardando…</span>
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- ── INDUMENTARIA ASIGNADA ── --}}
    @if($entregas->isNotEmpty())
    <div style="margin-top:1.75rem;">
        <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;color:var(--text-muted);letter-spacing:.06em;margin-bottom:.6rem;display:flex;align-items:center;gap:8px;">
            <span>Indumentaria Asignada</span>
            <span style="background:rgba(59,130,246,.1);color:#2563eb;padding:1px 8px;border-radius:999px;font-size:.68rem;">{{ $entregas->count() }} entrega(s)</span>
        </div>
        <div style="border-radius:.7rem;border:1px solid var(--border-color);overflow-x:auto;">
            <table class="data-table subtle" style="min-width:620px;">
                <thead>
                    <tr>
                        <th>Artículo</th>
                        <th>Categoría</th>
                        <th>Condición</th>
                        <th style="text-align:center;">Cant.</th>
                        <th>Fecha Entrega</th>
                        <th>Estado</th>
                        <th>Vence Devolución</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($entregas as $ent)
                    @php
                        $entEstCol = match($ent->estado->value ?? '') {
                            'pendiente_devolucion' => ['bg'=>'rgba(245,158,11,.15)', 'c'=>'#d97706'],
                            'devuelto'             => ['bg'=>'rgba(34,197,94,.15)',  'c'=>'#16a34a'],
                            default                => ['bg'=>'rgba(107,114,128,.1)', 'c'=>'#6b7280'],
                        };
                        $vencido = $ent->fecha_devolucion_esperada
                            && $ent->fecha_devolucion_esperada->isPast()
                            && $ent->estado === \App\Enums\EstadoEntregaIndumentaria::PendienteDevolucion;
                    @endphp
                    <tr>
                        <td style="font-weight:600;font-size:.82rem;">{{ $ent->indumentaria?->nombre ?? '—' }}</td>
                        <td>
                            <span style="display:inline-flex;padding:2px 7px;border-radius:999px;font-size:.7rem;font-weight:600;background:rgba(59,130,246,.1);color:#2563eb;white-space:nowrap;">
                                {{ $ent->indumentaria?->categoria?->getLabel() ?? '—' }}
                            </span>
                        </td>
                        <td style="font-size:.78rem;color:#6b7280;">{{ $ent->indumentaria?->condicion?->getLabel() ?? '—' }}</td>
                        <td style="text-align:center;font-weight:700;font-size:.88rem;">{{ $ent->cantidad }}</td>
                        <td style="white-space:nowrap;font-size:.82rem;font-weight:600;">
                            <span style="font-size:.7rem;color:var(--text-muted);text-transform:capitalize;">{{ $ent->fecha_entrega->locale('es')->isoFormat('ddd') }}</span>
                            {{ $ent->fecha_entrega->format('d/m/Y') }}
                        </td>
                        <td>
                            <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;font-size:.72rem;font-weight:600;white-space:nowrap;background:{{ $entEstCol['bg'] }};color:{{ $entEstCol['c'] }};">
                                {{ $ent->estado->getLabel() }}
                            </span>
                        </td>
                        <td style="white-space:nowrap;font-size:.82rem;{{ $vencido ? 'color:#dc2626;font-weight:700;' : 'color:#6b7280;' }}">
                            @if($ent->fecha_devolucion_esperada)
                                <span style="font-size:.7rem;opacity:.7;text-transform:capitalize;">{{ $ent->fecha_devolucion_esperada->locale('es')->isoFormat('ddd') }}</span>
                                {{ $ent->fecha_devolucion_esperada->format('d/m/Y') }}
                                @if($vencido) <span style="margin-left:3px;">⚠</span> @endif
                            @else
                                <span style="color:#d1d5db;">—</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

@endif

</x-filament-panels::page>
