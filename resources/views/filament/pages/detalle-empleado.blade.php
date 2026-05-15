<x-filament-panels::page>
<style>
/* ── Layout ─────────────────────────────────────── */
.de-topbar   { display:flex; align-items:center; gap:12px; margin-bottom:1.1rem; flex-wrap:wrap; }
.de-autocmp  { flex:1; min-width:240px; position:relative; }
.de-autocmp input { width:100%; box-sizing:border-box; border:1px solid var(--border-color); border-radius:.5rem; padding:8px 32px 8px 10px; font-size:.88rem; background:var(--bg-card); color:var(--text-primary); }
.de-autocmp input:focus { outline:none; box-shadow:0 0 0 2px var(--border-focus); }
.de-autocmp input::placeholder { color:var(--text-placeholder); }
.de-drop     { position:absolute; left:0; top:calc(100% + 3px); z-index:200; background:var(--bg-card); border:1px solid var(--border-color); border-radius:.5rem; width:min(400px,90vw); max-height:220px; overflow-y:auto; box-shadow:0 4px 18px rgba(0,0,0,.13); }
.de-drop-item{ display:flex; align-items:center; gap:6px; padding:7px 11px; cursor:pointer; font-size:.83rem; border-bottom:1px solid var(--border-light); color:var(--text-secondary); }
.de-drop-item:hover { background:var(--bg-selected); }
.de-nav      { display:flex; align-items:center; gap:8px; flex-shrink:0; }
.de-mes      { font-size:1rem; font-weight:700; color:var(--text-primary); min-width:140px; text-align:center; }
/* ── Info Empleado ──────────────────────────────── */
.de-card     { border-radius:.65rem; border:1px solid var(--border-color); background:var(--bg-card); padding:13px 18px; margin-bottom:1rem; display:flex; flex-wrap:wrap; gap:16px; align-items:center; }
.de-card-name{ font-size:1.05rem; font-weight:700; color:var(--color-primary); }
.de-card-badge{ display:inline-flex; align-items:center; gap:4px; padding:2px 9px; border-radius:999px; background:rgba(59, 130, 246, 0.15); color:#2563eb; font-size:.76rem; font-weight:600; }
/* ── Resumen cards ─────────────────────────────── */
.de-stats    { display:grid; grid-template-columns:repeat(auto-fit,minmax(110px,1fr)); gap:10px; margin-bottom:1.1rem; }
.de-stat     { border-radius:.6rem; border:1px solid var(--border-color); background:var(--bg-card); padding:12px 14px; text-align:center; }
.de-stat-val { font-size:1.35rem; font-weight:700; color:var(--text-primary); line-height:1.1; }
.de-stat-lbl { font-size:.68rem; color:var(--text-muted); text-transform:uppercase; font-weight:600; margin-top:3px; }
.de-stat.blue  { border-color:rgba(59, 130, 246, 0.3); background:rgba(59, 130, 246, 0.08); }
.de-stat.green { border-color:rgba(34, 197, 94, 0.3); background:rgba(34, 197, 94, 0.08); }
.de-stat.amber { border-color:rgba(245, 158, 11, 0.3); background:rgba(245, 158, 11, 0.08); }
.de-stat.red   { border-color:rgba(239, 68, 68, 0.3); background:rgba(239, 68, 68, 0.08); }
.de-stat.purple{ border-color:rgba(139, 92, 246, 0.3); background:rgba(139, 92, 246, 0.08); }
.de-stat.sky   { border-color:rgba(14, 165, 233, 0.3); background:rgba(14, 165, 233, 0.08); }
/* ── Tabla ──────────────────────────────────────── */
.de-table    { width:100%; border-collapse:collapse; font-size:.83rem; }
.de-table th { padding:7px 12px; text-align:left; font-size:.68rem; text-transform:uppercase; color:var(--text-muted); font-weight:700; background:var(--bg-header); border-bottom:2px solid var(--border-light); white-space:nowrap; }
.de-table td { padding:7px 12px; border-top:1px solid var(--border-light); vertical-align:middle; color:var(--text-secondary); }
.de-table tr:hover td { background:var(--bg-hover); }
.de-table tr.fer-row td { background:rgba(239, 68, 68, 0.08); }
.de-table tr.fer-row:hover td { background:rgba(239, 68, 68, 0.12); }
/* ── Badges ─────────────────────────────────────── */
.badge       { display:inline-flex; align-items:center; gap:3px; padding:2px 8px; border-radius:999px; font-size:.72rem; font-weight:600; }
.badge-prog  { background:rgba(59, 130, 246, 0.15); color:#2563eb; }
.badge-aplic { background:rgba(34, 197, 94, 0.15); color:#16a34a; }
.badge-canc  { background:rgba(239, 68, 68, 0.15); color:#dc2626; }
.badge-fer   { background:rgba(239, 68, 68, 0.15); color:#c2410c; }
.badge-noct  { background:rgba(139, 92, 246, 0.15); color:#7c3aed; }
.dark .badge-prog  { background:rgba(59, 130, 246, 0.2); color:#93c5fd; }
.dark .badge-aplic { background:rgba(34, 197, 94, 0.2); color:#86efac; }
.dark .badge-canc  { background:rgba(239, 68, 68, 0.2); color:#fca5a5; }
.dark .badge-fer   { background:rgba(239, 68, 68, 0.2); color:#fca5a5; }
.dark .badge-noct  { background:rgba(139, 92, 246, 0.2); color:#c4b5fd; }
/* Cloak */
[x-cloak]    { display:none !important; }
</style>

@php
    $meses         = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    $todosEmpleados = $this->getEmpleados();
    $empleadoActual = $this->getEmpleadoActual();
    $filas          = $this->getFilas();
    $resumen        = $this->getResumen($filas);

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

{{-- ── BARRA SUPERIOR: AUTOCOMPLETE + NAVEGACIÓN MES ── --}}
<div class="de-topbar">

    {{-- Autocomplete empleado --}}
    <div
        class="de-autocmp"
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

        <div class="de-drop" x-show="open && filtered.length > 0" x-cloak>
            <template x-for="e in filtered" :key="e.id">
                <div
                    class="de-drop-item"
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
    <div class="de-nav">
        <x-filament::button wire:click="mesAnterior" icon="heroicon-o-chevron-left" color="gray" size="sm">‹</x-filament::button>
        <span class="de-mes">{{ $meses[$mes] }} {{ $anio }}</span>
        <x-filament::button wire:click="mesSiguiente" icon="heroicon-o-chevron-right" icon-position="after" color="gray" size="sm">›</x-filament::button>
    </div>
</div>

@if(! $empleadoActual)
    {{-- Estado vacío --}}
    <div style="text-align:center;padding:3rem;color:#9ca3af;border:1px dashed #e5e7eb;border-radius:.75rem;">
        <div style="font-size:2rem;margin-bottom:.5rem;">👤</div>
        Seleccione un empleado para ver su detalle de turnos y horas asignadas.
    </div>

@else
    {{-- ── INFO DEL EMPLEADO ── --}}
    <div class="de-card">
        <div>
            <div class="de-card-name">{{ strtoupper($empleadoActual->apellido) }}, {{ $empleadoActual->nombre }}</div>
            <div style="margin-top:5px;display:flex;flex-wrap:wrap;gap:6px;">
                <span class="de-card-badge">Leg. {{ $empleadoActual->legajo }}</span>
                @if($empleadoActual->sector)
                    <span class="de-card-badge" style="background:#e0e7ff;color:#3730a3;">{{ $empleadoActual->sector->nombre }}</span>
                @endif
                @if($empleadoActual->cargo)
                    <span class="de-card-badge" style="background:#d1fae5;color:#065f46;">{{ $empleadoActual->cargo->nombre }}</span>
                @endif
                @if($empleadoActual->turno)
                    <span class="de-card-badge" style="background:#fef9c3;color:#713f12;">
                        Turno base: {{ $empleadoActual->turno->abreviatura ?? $empleadoActual->turno->nombre }}
                    </span>
                @endif
            </div>
        </div>
        <div style="margin-left:auto;font-size:.78rem;color:#6b7280;">
            {{ $meses[$mes] }} {{ $anio }}
        </div>
    </div>

    {{-- ── TARJETAS RESUMEN ── --}}
    <div class="de-stats">
        <div class="de-stat blue">
            <div class="de-stat-val">{{ $resumen['totalDias'] }}</div>
            <div class="de-stat-lbl">Días Asignados</div>
        </div>
        <div class="de-stat green">
            <div class="de-stat-val">{{ number_format($resumen['totalHoras'], 1) }}</div>
            <div class="de-stat-lbl">Hs. Reales</div>
        </div>
        <div class="de-stat sky">
            <div class="de-stat-val">{{ number_format($resumen['totalDiurnas'], 1) }}</div>
            <div class="de-stat-lbl">Diurnas Reales</div>
        </div>
        <div class="de-stat purple">
            <div class="de-stat-val">{{ number_format($resumen['totalNoct'], 1) }}</div>
            <div class="de-stat-lbl">Noct. Reales</div>
        </div>
        <div class="de-stat amber">
            <div class="de-stat-val">{{ $resumen['diasFeriado'] }}</div>
            <div class="de-stat-lbl">Días c/ Feriado</div>
        </div>
        @if($resumen['horasFeriado'] > 0)
        <div class="de-stat red" style="border-color:#fca5a5;background:#fff1f2;">
            <div class="de-stat-val" style="color:#dc2626;">{{ number_format($resumen['horasFeriado'], 1) }}</div>
            <div class="de-stat-lbl" style="color:#dc2626;">Hs. en Feriado</div>
        </div>
        @endif
        @if($resumen['horasFeriado'] > 0)
        {{-- Horas pagadas (incluye ×2 en feriados) --}}
        <div class="de-stat red" style="border-color:#fca5a5;background:#fff1f2;">
            <div class="de-stat-val" style="color:#dc2626;">{{ number_format($resumen['horasPagadas'], 1) }}</div>
            <div class="de-stat-lbl" style="color:#dc2626;">Hs. Pagadas</div>
        </div>
        <div class="de-stat" style="border-color:#fca5a5;background:#fff1f2;">
            <div class="de-stat-val" style="color:#0369a1;">{{ number_format($resumen['diurnasPagadas'], 1) }}</div>
            <div class="de-stat-lbl" style="color:#dc2626;">Diur. Pagadas</div>
        </div>
        <div class="de-stat" style="border-color:#fca5a5;background:#fff1f2;">
            <div class="de-stat-val" style="color:#6d28d9;">{{ number_format($resumen['noctPagadas'], 1) }}</div>
            <div class="de-stat-lbl" style="color:#dc2626;">Noct. Pagadas</div>
        </div>
        @endif
        <div class="de-stat green" style="border-color:#bbf7d0;">
            <div class="de-stat-val">{{ $resumen['diasAplicado'] }}</div>
            <div class="de-stat-lbl">Aplicados</div>
        </div>
        @if($resumen['sinHoras'] > 0)
        <div class="de-stat red">
            <div class="de-stat-val">{{ $resumen['sinHoras'] }}</div>
            <div class="de-stat-lbl">Sin horario</div>
        </div>
        @endif
    </div>

    {{-- ── TABLA DE DETALLE ── --}}
    @if(empty($filas))
        <div style="text-align:center;padding:2rem;color:#9ca3af;border:1px solid #e5e7eb;border-radius:.75rem;">
            Sin asignaciones para {{ $meses[$mes] }} {{ $anio }}.
        </div>
    @else
        <div style="border-radius:.7rem;border:1px solid #e5e7eb;overflow:hidden;">
            <table class="de-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Día</th>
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
                    </tr>
                </thead>
                <tbody>
                    @foreach($filas as $f)
                        @php
                            $prog         = $f['prog'];
                            $fecha        = $f['fecha'];
                            $turno        = $f['turno'];
                            $esFer        = $f['esFer'];
                            $horasFer     = $f['horasFeriado'];
                            $fr           = $f['franjas'];
                            $frPag        = $f['franjasPagadas'];
                            $diaNom       = ['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'][$fecha->dayOfWeek];
                            $esDom        = $fecha->dayOfWeek === 0;
                            $esSab        = $fecha->dayOfWeek === 6;
                            // Feriado parcial: solo parte del turno cae en feriado (cruza medianoche)
                            $esFerParcial = $esFer && $fr['total'] !== null && $horasFer > 0 && $horasFer < $fr['total'];
                            $esFerTotal   = $esFer && $fr['total'] !== null && $horasFer >= $fr['total'];
                        @endphp
                        <tr class="{{ $esFer ? 'fer-row' : '' }}">
                            {{-- Fecha --}}
                            <td style="white-space:nowrap;font-weight:600;">
                                {{ $fecha->format('d/m/Y') }}
                            </td>

                            {{-- Día semana --}}
                            <td style="color:{{ $esDom ? '#ef4444' : ($esSab ? '#3b82f6' : '#374151') }};font-weight:600;font-size:.78rem;">
                                {{ $diaNom }}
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
                            <td style="font-family:monospace;color:#374151;">
                                {{ $turno?->hora_entrada ? substr($turno->hora_entrada,0,5) : '—' }}
                            </td>

                            {{-- Salida --}}
                            <td style="font-family:monospace;color:#374151;">
                                {{ $turno?->hora_salida ? substr($turno->hora_salida,0,5) : '—' }}
                                @if($turno?->hora_salida && $turno?->hora_entrada && $turno->hora_salida <= $turno->hora_entrada)
                                    <span style="font-size:.6rem;color:#6b7280;" title="Cruza medianoche">+1</span>
                                @endif
                            </td>

                            {{-- Total Hs (reales) --}}
                            <td style="text-align:right;font-family:monospace;">
                                @if($fr['total'] !== null)
                                    @if($esFerTotal)
                                        {{-- Turno completo en feriado: mostrar tachado --}}
                                        <span style="opacity:.5;text-decoration:line-through;font-size:.78rem;">{{ number_format($fr['total'],2) }}</span>
                                    @elseif($esFerParcial)
                                        {{-- Turno parcial feriado: mostrar total + cuántas son feriado --}}
                                        <div style="display:flex;flex-direction:column;align-items:flex-end;gap:1px;">
                                            <span style="font-weight:600;">{{ number_format($fr['total'],2) }}</span>
                                            <span style="font-size:.63rem;color:#c2410c;background:#ffedd5;padding:0 4px;border-radius:3px;">
                                                ★ {{ number_format($horasFer,2) }} fer.
                                            </span>
                                        </div>
                                    @else
                                        <span style="font-weight:600;">{{ number_format($fr['total'],2) }}</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>

                            {{-- Diurnas (reales) --}}
                            <td style="text-align:right;font-family:monospace;color:#0369a1;">
                                @if($fr['diurnas'] !== null)
                                    @if($esFerTotal && $fr['diurnas'] > 0)
                                        <span style="opacity:.5;text-decoration:line-through;font-size:.78rem;">{{ number_format($fr['diurnas'],2) }}</span>
                                    @else
                                        {{ number_format($fr['diurnas'],2) }}
                                    @endif
                                @else
                                    —
                                @endif
                            </td>

                            {{-- Nocturnas (reales) --}}
                            <td style="text-align:right;font-family:monospace;">
                                @if($fr['nocturnas'] !== null)
                                    @if($esFerTotal && $fr['nocturnas'] > 0)
                                        <span class="badge badge-noct" style="opacity:.5;text-decoration:line-through;font-size:.78rem;">{{ number_format($fr['nocturnas'],2) }}</span>
                                    @elseif($fr['nocturnas'] > 0)
                                        <span class="badge badge-noct">{{ number_format($fr['nocturnas'],2) }}</span>
                                    @else
                                        <span style="color:#d1d5db;">0.00</span>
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
                                            <span style="font-weight:700;color:#dc2626;">{{ number_format($frPag['total'],2) }}</span>
                                            <div style="display:flex;gap:4px;">
                                                @if($frPag['diurnas'] > 0)
                                                    <span style="font-size:.65rem;font-weight:700;color:#0369a1;background:#e0f2fe;padding:1px 4px;border-radius:3px;">☀ {{ number_format($frPag['diurnas'],2) }}</span>
                                                @endif
                                                @if($frPag['nocturnas'] > 0)
                                                    <span style="font-size:.65rem;font-weight:700;color:#6d28d9;background:#ede9fe;padding:1px 4px;border-radius:3px;">🌙 {{ number_format($frPag['nocturnas'],2) }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    @else
                                        <span style="font-weight:600;color:#374151;">{{ number_format($frPag['total'],2) }}</span>
                                    @endif
                                @else
                                    <span style="color:#d1d5db;">—</span>
                                @endif
                            </td>

                            {{-- Feriado --}}
                            <td>
                                @if($esFerTotal)
                                    <span class="badge badge-fer">★ ×2</span>
                                @elseif($esFerParcial)
                                    <span class="badge badge-fer" title="{{ number_format($horasFer,2) }} hs en feriado">
                                        ★ {{ number_format($horasFer,2) }}hs
                                    </span>
                                @else
                                    <span style="color:#d1d5db;font-size:.75rem;">—</span>
                                @endif
                            </td>

                            {{-- Estado --}}
                            <td>
                                @php $est = $prog->estado; @endphp
                                <span class="badge {{ $est === 'aplicado' ? 'badge-aplic' : ($est === 'cancelado' ? 'badge-canc' : 'badge-prog') }}">
                                    {{ ucfirst($est) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>

                {{-- TOTALES --}}
                <tfoot>
                    <tr style="background:#f9fafb;font-weight:700;">
                        <td colspan="6" style="padding:8px 12px;color:#374151;font-size:.8rem;">
                            REALES — {{ $resumen['totalDias'] }} día(s)
                        </td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:#1f2937;">
                            {{ number_format($resumen['totalHoras'],2) }}
                        </td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:#0369a1;">
                            {{ number_format($resumen['totalDiurnas'],2) }}
                        </td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:#6d28d9;">
                            {{ number_format($resumen['totalNoct'],2) }}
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
                        <td colspan="6" style="padding:8px 12px;color:#dc2626;font-size:.8rem;">
                            PAGADO (incl. ×2 feriados)
                        </td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:#dc2626;">
                            {{ number_format($resumen['horasPagadas'],2) }}
                        </td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:#0369a1;">
                            {{ number_format($resumen['diurnasPagadas'],2) }}
                        </td>
                        <td style="text-align:right;padding:8px 12px;font-family:monospace;color:#6d28d9;">
                            {{ number_format($resumen['noctPagadas'],2) }}
                        </td>
                        <td style="padding:8px 12px;font-size:.8rem;color:#dc2626;font-weight:800;">×2</td>
                        <td colspan="2" style="padding:8px 12px;color:#dc2626;font-size:.75rem;">
                            {{ number_format($resumen['horasFeriado'],2) }} hs feriado
                        </td>
                    </tr>
                    @endif
                </tfoot>
            </table>
        </div>
    @endif
@endif

</x-filament-panels::page>
