<x-filament-panels::page>
<style>
/* ── Calendario ─────────────────────────────────── */
.gct-cal          { border:1px solid #e5e7eb; border-radius:.75rem; overflow:hidden; margin-bottom:1.25rem; }
.gct-header       { display:grid; grid-template-columns:repeat(7,1fr); background:#f3f4f6; }
.gct-header-cell  { padding:8px 4px; text-align:center; font-size:.72rem; font-weight:700; color:#6b7280; text-transform:uppercase; }
.gct-header-cell.dom { color:#ef4444; }
.gct-header-cell.sab { color:#3b82f6; }
.gct-week         { display:grid; grid-template-columns:repeat(7,1fr); border-top:1px solid #f3f4f6; }
.gct-day          { min-height:92px; padding:5px 7px; cursor:pointer; background:#fff; border:none; text-align:left; width:100%; transition:background .12s; border-left:1px solid #f3f4f6; display:flex; flex-direction:column; }
.gct-day:first-child { border-left:none; }
.gct-day:hover    { background:#f9fafb; }
.gct-day.empty    { background:#f9fafb; cursor:default; min-height:92px; }
.gct-day.hoy      { background:#fefce8; }
.gct-day.selec    { background:#eff6ff; box-shadow:inset 0 0 0 2px #3b82f6; }
.gct-day.feriado  { background:#fff1f2; }
.gct-num          { display:inline-flex; align-items:center; justify-content:center; width:26px; height:26px; border-radius:50%; font-size:.82rem; font-weight:600; color:#374151; }
.gct-num.hoy-c    { background:#3b82f6; color:#fff; }
.gct-num.dom-c    { color:#ef4444; }
.gct-num.sab-c    { color:#3b82f6; }
.gct-num.fer-c    { color:#ef4444; }
.gct-badge        { display:inline-block; margin-top:2px; font-size:.65rem; padding:1px 5px; border-radius:999px; background:#dcfce7; color:#15803d; font-weight:600; }
/* ── Horas en celda ─────────────────────────────── */
.gct-hrow         { display:flex; flex-wrap:wrap; gap:3px; margin-top:4px; }
.gct-hd           { font-size:.58rem; font-weight:700; color:#0369a1; background:#e0f2fe; padding:1px 5px; border-radius:3px; white-space:nowrap; }
.gct-hn           { font-size:.58rem; font-weight:700; color:#6d28d9; background:#ede9fe; padding:1px 5px; border-radius:3px; white-space:nowrap; }
.gct-fer-lbl      { font-size:.58rem; color:#dc2626; font-weight:700; margin-top:auto; padding-top:2px; }
/* ── Panel ─────────────────────────────────────── */
.gct-panel        { border-radius:.75rem; border:1px solid #bfdbfe; overflow:hidden; margin-bottom:1rem; }
.gct-panel-head   { display:flex; flex-wrap:wrap; align-items:center; gap:12px; padding:12px 18px; background:#eff6ff; border-bottom:1px solid #bfdbfe; }
.gct-chips        { display:flex; flex-wrap:wrap; gap:6px; }
.gct-chip         { display:inline-flex; align-items:center; gap:4px; padding:2px 8px; border-radius:999px; background:#dbeafe; color:#1d4ed8; font-size:.75rem; font-weight:600; }
.gct-chip button  { border:none; background:none; cursor:pointer; color:#60a5fa; font-size:.85rem; line-height:1; padding:0 0 0 2px; }
.gct-chip button:hover { color:#1d4ed8; }
.gct-all-row      { display:flex; align-items:center; gap:8px; margin-left:auto; flex-shrink:0; }
.gct-table        { width:100%; border-collapse:collapse; font-size:.85rem; }
.gct-table th     { padding:7px 14px; text-align:left; font-size:.7rem; text-transform:uppercase; color:#9ca3af; font-weight:700; background:#f9fafb; }
.gct-table td     { padding:7px 14px; border-top:1px solid #f3f4f6; vertical-align:middle; }
.gct-table tr:hover td { background:#f9fafb; }
.gct-sel          { width:100%; border:1px solid #d1d5db; border-radius:.45rem; padding:5px 8px; font-size:.82rem; background:#fff; }
.gct-sel:focus    { outline:none; box-shadow:0 0 0 2px #3b82f6; }
.gct-foot         { display:flex; flex-wrap:wrap; align-items:center; gap:12px; padding:8px 18px; background:#f9fafb; border-top:1px solid #f3f4f6; font-size:.72rem; color:#9ca3af; }
/* ── Leyenda turnos ─────────────────────────────── */
.gct-leyenda      { display:flex; flex-wrap:wrap; gap:7px; align-items:center; margin-top:.75rem; }
.gct-tleg         { display:inline-flex; align-items:center; gap:4px; padding:3px 10px; border-radius:999px; font-size:.73rem; }
/* Alpine cloak */
[x-cloak]         { display:none !important; }
</style>

@php
    $meses          = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    $diasNombres    = ['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'];   // semana empieza en domingo
    $semanas        = $this->getSemanasMes();
    $infoMes        = $this->getInfoMes();
    $hoy            = \Carbon\Carbon::today()->toDateString();
    $selec          = $diasSeleccionados;
    $todosEmpleados = $this->getAllEmpleados();
    $empJson        = $todosEmpleados->map(function ($e) {
                          return [
                              'id'     => (string) $e->id,
                              'nombre' => $e->apellido.', '.$e->nombre,
                              'leg'    => $e->legajo,
                              'sector' => $e->sector ? $e->sector->nombre : '',
                              'label'  => $e->apellido.', '.$e->nombre.' (Leg.'.$e->legajo.')',
                          ];
                      })->values()->toJson();

    // Feriados del mes actual → para el <div id="gct-meta"> (se actualiza vía morphdom al cambiar mes)
    $ferMes = [];
    $dCursor = \Carbon\Carbon::create($anio, $mes, 1);
    $dFin    = $dCursor->copy()->endOfMonth();
    while ($dCursor->lessThanOrEqualTo($dFin)) {
        if (\App\Services\FeriadoService::esFeriado($dCursor)) {
            $ferMes[] = $dCursor->toDateString();
        }
        $dCursor->addDay();
    }
    $feriadosDatesJson = json_encode($ferMes);

    // Pre-calcular horas diurnas/nocturnas de cada turno (para Alpine en el formulario)
    $turnosJson     = \App\Models\Turno::orderBy('nombre')->get()->map(function ($t) {
                          $d = $n = null;
                          if ($t->hora_entrada && $t->hora_salida) {
                              $hoy  = \Carbon\Carbon::today()->toDateString();
                              $fr   = \App\Services\CalculadorHorasService::calcularFranjas(
                                          \Carbon\Carbon::parse($hoy.' '.$t->hora_entrada),
                                          \Carbon\Carbon::parse($hoy.' '.$t->hora_salida)
                                      );
                              $d = $fr['diurnas'];
                              $n = $fr['nocturnas'];
                          }
                          return [
                              'id'       => (string) $t->id,
                              'entrada'  => $t->hora_entrada ? substr($t->hora_entrada, 0, 5) : null,
                              'salida'   => $t->hora_salida  ? substr($t->hora_salida,  0, 5) : null,
                              'diurnas'  => $d,
                              'nocturnas'=> $n,
                              'total'    => ($d !== null && $n !== null) ? round($d + $n, 2) : null,
                          ];
                      })->values()->toJson();
@endphp
<script>
    window._gctEmpleados = {!! $empJson !!};
    window._gctTurnos    = {!! $turnosJson !!};
</script>
{{-- Metadata: feriados del mes actual. Morphdom actualiza data-feriados al cambiar de mes. --}}
<div id="gct-meta" data-feriados='{!! $feriadosDatesJson !!}' style="display:none;"></div>

{{-- ── NAVEGACIÓN MES ─────────────────────────────── --}}
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.9rem;">
    <x-filament::button wire:click="mesAnterior" icon="heroicon-o-chevron-left" color="gray" size="sm">Anterior</x-filament::button>
    <span style="font-size:1.15rem;font-weight:700;color:#1f2937;">{{ $meses[$mes] }} {{ $anio }}</span>
    <x-filament::button wire:click="mesSiguiente" icon="heroicon-o-chevron-right" icon-position="after" color="gray" size="sm">Siguiente</x-filament::button>
</div>

@if(!empty($selec))
<div style="margin-bottom:.6rem;font-size:.78rem;color:#6b7280;">
    <span style="font-weight:600;color:#3b82f6;">{{ count($selec) }}</span> día(s) seleccionado(s) —
    <button wire:click="limpiarSeleccion" style="color:#ef4444;background:none;border:none;cursor:pointer;font-size:.78rem;">Limpiar selección</button>
</div>
@endif

{{-- ── CALENDARIO ──────────────────────────────────── --}}
<div class="gct-cal">
    <div class="gct-header">
        @foreach($diasNombres as $i => $dn)
            <div class="gct-header-cell {{ $i===0 ? 'dom' : ($i===6 ? 'sab' : '') }}">{{ $dn }}</div>
        @endforeach
    </div>

    @foreach($semanas as $semana)
        <div class="gct-week">
            @foreach($semana as $colIdx => $dia)
                @if($dia === null)
                    <div class="gct-day empty"></div>
                @else
                    @php
                        $f        = $dia->toDateString();
                        $esHoy    = $f === $hoy;
                        $esSelec  = in_array($f, $selec);
                        $esFer    = $this->esFeriado($f);
                        $dInfo    = $infoMes[$f] ?? null;
                        $conteo   = $dInfo['total'] ?? 0;
                        $diurnas  = $dInfo ? round($dInfo['diurnas'],  1) : 0;
                        $noct     = $dInfo ? round($dInfo['nocturnas'], 1) : 0;
                        $esDom    = $colIdx === 0;
                        $esSab    = $colIdx === 6;
                        $clsDia   = 'gct-day'
                            . ($esSelec ? ' selec' : '')
                            . ($esHoy && !$esSelec ? ' hoy' : '')
                            . ($esFer && !$esSelec && !$esHoy ? ' feriado' : '');
                        $clsNum   = 'gct-num'
                            . ($esHoy ? ' hoy-c' : ($esDom ? ' dom-c' : ($esSab ? ' sab-c' : ($esFer ? ' fer-c' : ''))));
                        $fmtH     = fn($h) => ($h == (int)$h ? (int)$h : $h);
                    @endphp
                    <button wire:click="toggleDia('{{ $f }}')" class="{{ $clsDia }}">
                        {{-- Número del día --}}
                        <span class="{{ $clsNum }}">{{ $dia->day }}</span>

                        {{-- Badge empleados asignados --}}
                        @if($conteo > 0)
                            <span class="gct-badge">{{ $conteo }} emp.</span>
                        @endif

                        {{-- Horas diurnas / nocturnas (con doble si feriado) --}}
                        @if($conteo > 0 && ($diurnas > 0 || $noct > 0))
                            <div class="gct-hrow">
                                @if($esFer)
                                    {{-- Feriado: mostrar horas reales tachadas + doble pagado --}}
                                    @if($diurnas > 0)
                                        <span class="gct-hd" style="opacity:.5;text-decoration:line-through;">☀ {{ $fmtH($diurnas) }}h</span>
                                        <span class="gct-hd" style="background:#fef2f2;color:#dc2626;border:1px solid #fca5a5;">☀ {{ $fmtH($diurnas * 2) }}h</span>
                                    @endif
                                    @if($noct > 0)
                                        <span class="gct-hn" style="opacity:.5;text-decoration:line-through;">🌙 {{ $fmtH($noct) }}h</span>
                                        <span class="gct-hn" style="background:#fdf4ff;color:#7c3aed;border:1px solid #d8b4fe;">🌙 {{ $fmtH($noct * 2) }}h</span>
                                    @endif
                                    <span style="font-size:.55rem;font-weight:800;color:#dc2626;">×2</span>
                                @else
                                    @if($diurnas > 0)
                                        <span class="gct-hd">☀ {{ $fmtH($diurnas) }}h</span>
                                    @endif
                                    @if($noct > 0)
                                        <span class="gct-hn">🌙 {{ $fmtH($noct) }}h</span>
                                    @endif
                                @endif
                            </div>
                        @endif

                        {{-- Feriado --}}
                        @if($esFer)
                            <span class="gct-fer-lbl">★ Feriado</span>
                        @endif
                    </button>
                @endif
            @endforeach
        </div>
    @endforeach
</div>

{{-- ── PANEL DE ASIGNACIÓN ─────────────────────────── --}}
@if(!empty($selec))
    @php
        $turnos    = $this->getTurnos();
        $objetivos = $this->getObjetivos();
    @endphp

    <div class="gct-panel">

        {{-- Encabezado: chips de días + asignar a todos --}}
        <div class="gct-panel-head">
            <div>
                <div style="font-size:.78rem;font-weight:600;color:#1e40af;margin-bottom:5px;">Días seleccionados:</div>
                <div class="gct-chips">
                    @foreach($selec as $f)
                        <span class="gct-chip">
                            {{ \Carbon\Carbon::parse($f)->locale('es')->isoFormat('ddd D/MM') }}
                            <button wire:click="toggleDia('{{ $f }}')" title="Quitar">✕</button>
                        </span>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Filas dinámicas de asignación --}}
        <div style="padding:14px 18px;">

            {{-- Cabecera de columnas --}}
            <div style="display:grid;grid-template-columns:minmax(180px,2fr) 110px minmax(140px,1.5fr) minmax(120px,1fr) 38px;gap:8px;margin-bottom:6px;font-size:.7rem;font-weight:700;text-transform:uppercase;color:#9ca3af;">
                <span>Empleado</span>
                <span>Sector</span>
                <span>Turno</span>
                <span>Objetivo</span>
                <span></span>
            </div>

            {{-- Filas --}}
            @foreach($filas as $idx => $fila)
                <div
                    x-data="{
                        empId:   $wire.entangle('filas.{{ $idx }}.empleado_id').live,
                        turnoId: $wire.entangle('filas.{{ $idx }}.turno_id'),
                        query: '',
                        open: false,
                        resumen: null,
                        resumenVisible: false,
                        resumenCargando: false,
                        get diasCount() { return ($wire.diasSeleccionados || []).length; },
                        get emps() { return window._gctEmpleados || []; },
                        get filtered() {
                            const q = this.query.toLowerCase().trim();
                            if (!q) return this.emps.slice(0, 20);
                            return this.emps.filter(e => e.label.toLowerCase().includes(q)).slice(0, 20);
                        },
                        get sectorActual() {
                            if (!this.empId) return '';
                            const e = this.emps.find(e => e.id === String(this.empId));
                            return e ? e.sector : '';
                        },
                        async cargarResumen() {
                            if (!this.empId) { this.resumen = null; this.resumenVisible = false; return; }
                            this.resumenCargando = true;
                            try {
                                this.resumen = await $wire.call('getEmpleadoResumen', parseInt(this.empId));
                                this.resumenVisible = true;
                            } finally {
                                this.resumenCargando = false;
                            }
                        },
                        get turnoInfo() {
                            if (!this.turnoId) return null;
                            return (window._gctTurnos || []).find(t => t.id === String(this.turnoId)) || null;
                        },
                        get totalDiurnas()  { return this.turnoInfo?.diurnas   != null ? (this.turnoInfo.diurnas   * this.diasCount).toFixed(1) : null; },
                        get totalNocturnas(){ return this.turnoInfo?.nocturnas  != null ? (this.turnoInfo.nocturnas * this.diasCount).toFixed(1) : null; },
                        get totalHoras()    { return this.turnoInfo?.total      != null ? (this.turnoInfo.total     * this.diasCount).toFixed(1) : null; },
                        // Feriados: lee del div#gct-meta (morphdom actualiza el atributo al cambiar mes)
                        get feriadosMes() {
                            const el = document.getElementById('gct-meta');
                            return el ? JSON.parse(el.dataset.feriados || '[]') : [];
                        },
                        get feriadosDias()  { return ($wire.diasSeleccionados || []).filter(d => this.feriadosMes.includes(d)).length; },
                        get normalesDias()  { return Math.max(0, this.diasCount - this.feriadosDias); },
                        // Horas pagadas considerando ×2 en feriados
                        get diurnasPagadas() {
                            if (this.turnoInfo?.diurnas == null) return null;
                            return ((this.turnoInfo.diurnas * this.normalesDias) + (this.turnoInfo.diurnas * this.feriadosDias * 2)).toFixed(1);
                        },
                        get nocturnasPagadas() {
                            if (this.turnoInfo?.nocturnas == null) return null;
                            return ((this.turnoInfo.nocturnas * this.normalesDias) + (this.turnoInfo.nocturnas * this.feriadosDias * 2)).toFixed(1);
                        },
                        get totalPagado() {
                            if (this.turnoInfo?.total == null) return null;
                            return ((this.turnoInfo.total * this.normalesDias) + (this.turnoInfo.total * this.feriadosDias * 2)).toFixed(1);
                        },
                        selectEmp(e) { this.empId = e.id; this.query = e.label; this.open = false; this.cargarResumen(); },
                        clearEmp()   { this.empId = ''; this.query = ''; this.open = false; this.resumen = null; this.resumenVisible = false; },
                        init() {
                            if (this.empId) {
                                const found = this.emps.find(e => e.id === String(this.empId));
                                if (found) { this.query = found.label; this.cargarResumen(); }
                            }
                        }
                    }"
                    style="display:grid;grid-template-columns:minmax(180px,2fr) 110px minmax(140px,1.5fr) minmax(120px,1fr) 38px;gap:8px;margin-bottom:10px;align-items:start;"
                >
                    {{-- Autocomplete Empleado --}}
                    <div style="position:relative;">
                        <input
                            type="text"
                            x-model="query"
                            @focus="open = true"
                            @input="open = true; if (!query) clearEmp();"
                            @blur="setTimeout(() => open = false, 180)"
                            @keydown.escape="open = false"
                            placeholder="Buscar empleado…"
                            autocomplete="off"
                            style="width:100%;box-sizing:border-box;border:1px solid #d1d5db;border-radius:.45rem;padding:6px 30px 6px 8px;font-size:.82rem;background:#fff;"
                        />
                        {{-- Botón limpiar --}}
                        <button
                            x-show="empId"
                            x-cloak
                            @click.prevent="clearEmp()"
                            type="button"
                            style="position:absolute;right:6px;top:50%;transform:translateY(-50%);border:none;background:none;color:#9ca3af;cursor:pointer;font-size:.9rem;line-height:1;padding:0;"
                            title="Limpiar"
                        >✕</button>
                        {{-- Dropdown resultados --}}
                        <div
                            x-show="open && filtered.length > 0"
                            x-cloak
                            style="position:absolute;left:0;top:calc(100% + 2px);z-index:200;background:#fff;border:1px solid #d1d5db;border-radius:.45rem;width:min(360px,90vw);max-height:210px;overflow-y:auto;box-shadow:0 4px 18px rgba(0,0,0,.14);"
                        >
                            <template x-for="e in filtered" :key="e.id">
                                <div
                                    @mousedown.prevent="selectEmp(e)"
                                    @mouseenter="$el.style.background='#eff6ff'"
                                    @mouseleave="$el.style.background=''"
                                    style="display:flex;align-items:center;gap:6px;padding:7px 10px;cursor:pointer;font-size:.82rem;border-bottom:1px solid #f3f4f6;"
                                >
                                    <span x-text="e.nombre + ' (Leg.' + e.leg + ')'"></span>
                                    <span
                                        x-show="e.sector"
                                        x-text="e.sector"
                                        style="margin-left:auto;font-size:.68rem;background:#f3f4f6;color:#6b7280;padding:1px 6px;border-radius:999px;flex-shrink:0;"
                                    ></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Sector del empleado seleccionado --}}
                    <div
                        x-text="sectorActual || '—'"
                        style="font-size:.78rem;color:#6b7280;padding:8px 4px 0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"
                    ></div>

                    {{-- Select Turno + detalle de horas reactivo --}}
                    <div style="display:flex;flex-direction:column;gap:4px;">
                        <select x-model="turnoId"
                            style="width:100%;border:1px solid #d1d5db;border-radius:.45rem;padding:6px 8px;font-size:.82rem;background:#fff;">
                            <option value="">— Turno —</option>
                            @foreach($turnos as $t)
                                <option value="{{ $t->id }}" {{ $fila['turno_id'] == $t->id ? 'selected' : '' }}>
                                    {{ $t->abreviatura ? "[{$t->abreviatura}] " : '' }}{{ $t->nombre }}
                                    {{ $t->hora_entrada ? ' ('.substr($t->hora_entrada,0,5).'-'.substr($t->hora_salida,0,5).')' : '' }}
                                </option>
                            @endforeach
                        </select>

                        {{-- Horas del turno seleccionado (por día y × días) --}}
                        <div x-show="turnoInfo" x-cloak
                            style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:.35rem;padding:5px 8px;">

                            {{-- Horario --}}
                            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:3px;">
                                <span style="font-size:.68rem;color:#374151;font-family:monospace;font-weight:600;"
                                    x-text="turnoInfo ? turnoInfo.entrada + ' – ' + turnoInfo.salida : ''"></span>
                                <span style="font-size:.63rem;color:#9ca3af;">por día:</span>
                                <span x-show="turnoInfo?.diurnas > 0" class="gct-hd"
                                    x-text="'☀ ' + turnoInfo?.diurnas + 'h'"></span>
                                <span x-show="turnoInfo?.nocturnas > 0" class="gct-hn"
                                    x-text="'🌙 ' + turnoInfo?.nocturnas + 'h'"></span>
                            </div>

                            {{-- Total × días seleccionados (con desglose feriado si aplica) --}}
                            <div x-show="turnoInfo">

                                {{-- Caso: mezcla de normales + feriados --}}
                                <template x-if="feriadosDias > 0 && normalesDias > 0">
                                    <div style="display:flex;flex-direction:column;gap:3px;">
                                        <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;">
                                            <span style="font-size:.62rem;color:#6b7280;" x-text="normalesDias + (normalesDias > 1 ? ' normales:' : ' normal:')"></span>
                                            <span x-show="turnoInfo?.diurnas > 0" class="gct-hd" x-text="'☀ ' + (turnoInfo.diurnas * normalesDias).toFixed(1) + 'h'"></span>
                                            <span x-show="turnoInfo?.nocturnas > 0" class="gct-hn" x-text="'🌙 ' + (turnoInfo.nocturnas * normalesDias).toFixed(1) + 'h'"></span>
                                        </div>
                                        <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;">
                                            <span style="font-size:.62rem;color:#dc2626;font-weight:600;" x-text="'★ ' + feriadosDias + (feriadosDias > 1 ? ' feriados ×2:' : ' feriado ×2:')"></span>
                                            <span x-show="turnoInfo?.diurnas > 0" class="gct-hd" style="background:#fef2f2;color:#dc2626;border:1px solid #fca5a5;" x-text="'☀ ' + (turnoInfo.diurnas * feriadosDias * 2).toFixed(1) + 'h'"></span>
                                            <span x-show="turnoInfo?.nocturnas > 0" class="gct-hn" style="background:#fdf4ff;color:#7c3aed;border:1px solid #d8b4fe;" x-text="'🌙 ' + (turnoInfo.nocturnas * feriadosDias * 2).toFixed(1) + 'h'"></span>
                                        </div>
                                        <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;border-top:1px solid #e5e7eb;padding-top:3px;">
                                            <span style="font-size:.63rem;font-weight:700;color:#374151;">Total pagado:</span>
                                            <span x-show="diurnasPagadas > 0" class="gct-hd" x-text="'☀ ' + diurnasPagadas + 'h'"></span>
                                            <span x-show="nocturnasPagadas > 0" class="gct-hn" x-text="'🌙 ' + nocturnasPagadas + 'h'"></span>
                                            <span style="font-size:.68rem;font-weight:700;color:#1f2937;" x-text="'= ' + totalPagado + 'h'"></span>
                                        </div>
                                    </div>
                                </template>

                                {{-- Caso: solo feriados --}}
                                <template x-if="feriadosDias > 0 && normalesDias === 0">
                                    <div style="display:flex;flex-direction:column;gap:3px;">
                                        <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;">
                                            <span style="font-size:.62rem;color:#dc2626;font-weight:600;" x-text="'★ ' + feriadosDias + (feriadosDias > 1 ? ' feriados ×2:' : ' feriado ×2:')"></span>
                                            <span x-show="turnoInfo?.diurnas > 0" class="gct-hd" style="opacity:.5;text-decoration:line-through;" x-text="'☀ ' + totalDiurnas + 'h'"></span>
                                            <span x-show="turnoInfo?.diurnas > 0" class="gct-hd" style="background:#fef2f2;color:#dc2626;border:1px solid #fca5a5;" x-text="'☀ ' + diurnasPagadas + 'h pagadas'"></span>
                                        </div>
                                        <div x-show="turnoInfo?.nocturnas > 0" style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;">
                                            <span class="gct-hn" style="opacity:.5;text-decoration:line-through;" x-text="'🌙 ' + totalNocturnas + 'h'"></span>
                                            <span class="gct-hn" style="background:#fdf4ff;color:#7c3aed;border:1px solid #d8b4fe;" x-text="'🌙 ' + nocturnasPagadas + 'h pagadas'"></span>
                                        </div>
                                    </div>
                                </template>

                                {{-- Caso: sin feriados, display normal --}}
                                <template x-if="feriadosDias === 0">
                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                        <span style="font-size:.63rem;color:#9ca3af;"
                                              x-text="diasCount > 1 ? '× ' + diasCount + ' días =' : 'Total:'"></span>
                                        <span x-show="totalDiurnas > 0" class="gct-hd"
                                              x-text="'☀ ' + totalDiurnas + 'h'"></span>
                                        <span x-show="totalNocturnas > 0" class="gct-hn"
                                              x-text="'🌙 ' + totalNocturnas + 'h'"></span>
                                        <span x-show="diasCount > 1 && totalHoras"
                                              style="font-size:.68rem;font-weight:700;color:#1f2937;"
                                              x-text="'= ' + totalHoras + 'h total'"></span>
                                    </div>
                                </template>

                            </div>
                        </div>
                    </div>

                    {{-- Resumen mes del empleado seleccionado --}}
                    <div x-show="resumenVisible || resumenCargando" x-cloak
                        style="grid-column:1/-1;margin-top:-2px;margin-bottom:4px;">

                        {{-- Cargando --}}
                        <div x-show="resumenCargando" style="font-size:.75rem;color:#9ca3af;padding:4px 0;">Cargando programaciones…</div>

                        {{-- Resumen cargado --}}
                        <div x-show="resumen && !resumenCargando" x-cloak
                            style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:.45rem;padding:8px 12px;">

                            {{-- Header con totales --}}
                            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:6px;">
                                <span style="font-size:.72rem;font-weight:700;color:#374151;"
                                    x-text="'Mes actual: ' + (resumen?.total ?? 0) + ' turno(s)'"></span>
                                <span x-show="resumen?.diurnas > 0" class="gct-hd"
                                    x-text="'☀ ' + resumen.diurnas + 'h'"></span>
                                <span x-show="resumen?.nocturnas > 0" class="gct-hn"
                                    x-text="'🌙 ' + resumen.nocturnas + 'h'"></span>
                                <span style="font-size:.72rem;font-weight:700;color:#1f2937;"
                                    x-text="'= ' + ((resumen?.diurnas ?? 0) + (resumen?.nocturnas ?? 0)).toFixed(1) + 'h'"></span>

                                {{-- Proyección: suma las horas nuevas si hay turno seleccionado --}}
                                <template x-if="turnoInfo && diasCount > 0">
                                    <span style="display:inline-flex;align-items:center;gap:4px;">
                                        <span style="font-size:.68rem;color:#6b7280;">+</span>
                                        <span x-show="turnoInfo?.diurnas > 0" class="gct-hd" style="opacity:.7;"
                                            x-text="'☀ ' + totalDiurnas + 'h'"></span>
                                        <span x-show="turnoInfo?.nocturnas > 0" class="gct-hn" style="opacity:.7;"
                                            x-text="'🌙 ' + totalNocturnas + 'h'"></span>
                                        <span style="font-size:.72rem;font-weight:700;"
                                            :style="(((resumen?.diurnas ?? 0) + (resumen?.nocturnas ?? 0)) + parseFloat(totalHoras ?? 0)) > 200 ? 'color:#dc2626' : 'color:#16a34a'"
                                            x-text="'→ ' + (((resumen?.diurnas ?? 0) + (resumen?.nocturnas ?? 0)) + parseFloat(totalHoras ?? 0)).toFixed(1) + 'h proyectado'">
                                        </span>
                                    </span>
                                </template>

                                <template x-if="resumen?.objetivos?.length">
                                    <span style="font-size:.68rem;color:#6b7280;">
                                        Objetivos:
                                        <template x-for="obj in resumen.objetivos" :key="obj">
                                            <span x-text="obj"
                                                style="display:inline-block;background:#dbeafe;color:#1d4ed8;padding:1px 6px;border-radius:999px;margin-left:3px;font-size:.65rem;font-weight:600;"></span>
                                        </template>
                                    </span>
                                </template>
                                <button @click="resumenVisible = !resumenVisible"
                                    style="margin-left:auto;font-size:.68rem;color:#6b7280;background:none;border:none;cursor:pointer;padding:0;"
                                    x-text="resumenVisible ? '▲ ocultar' : '▼ ver días'"></button>
                            </div>

                            {{-- Alerta +200h (actual o proyectado) --}}
                            <div x-show="(((resumen?.diurnas ?? 0) + (resumen?.nocturnas ?? 0)) + parseFloat(totalHoras ?? 0)) > 200" x-cloak
                                style="display:flex;align-items:center;gap:6px;padding:5px 10px;background:#fef3c7;border:1px solid #fbbf24;border-radius:.35rem;font-size:.72rem;font-weight:600;color:#92400e;margin-bottom:4px;">
                                ⚠ Supera las 200h en el mes —
                                <span x-text="'proyectado: ' + (((resumen?.diurnas ?? 0) + (resumen?.nocturnas ?? 0)) + parseFloat(totalHoras ?? 0)).toFixed(1) + 'h'"></span>
                            </div>

                            {{-- Días detallados --}}
                            <div x-show="resumenVisible && resumen?.dias?.length" x-cloak
                                style="display:flex;flex-wrap:wrap;gap:4px;">
                                <template x-for="d in (resumen?.dias ?? [])" :key="d.fecha">
                                    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:.35rem;padding:3px 7px;font-size:.67rem;white-space:nowrap;">
                                        <span style="font-weight:700;color:#374151;" x-text="d.fecha"></span>
                                        <span style="color:#6b7280;" x-text="' ' + d.turno"></span>
                                        <span x-show="d.objetivo !== '—'" style="color:#1d4ed8;font-size:.6rem;" x-text="' · ' + d.objetivo"></span>
                                        <span x-show="d.diurnas" class="gct-hd" style="margin-left:2px;font-size:.6rem;" x-text="'☀' + d.diurnas + 'h'"></span>
                                        <span x-show="d.nocturnas" class="gct-hn" style="margin-left:2px;font-size:.6rem;" x-text="'🌙' + d.nocturnas + 'h'"></span>
                                    </div>
                                </template>
                            </div>

                            <div x-show="!resumen?.dias?.length" style="font-size:.72rem;color:#9ca3af;font-style:italic;">
                                Sin turnos asignados en este mes.
                            </div>
                        </div>
                    </div>

                    {{-- Select Objetivo --}}
                    <div>
                        <select wire:model="filas.{{ $idx }}.objetivo_id"
                            style="width:100%;border:1px solid #d1d5db;border-radius:.45rem;padding:6px 8px;font-size:.82rem;background:#fff;">
                            <option value="">— Objetivo —</option>
                            @foreach($objetivos as $obj)
                                <option value="{{ $obj->id }}" {{ ($fila['objetivo_id'] ?? '') == $obj->id ? 'selected' : '' }}>
                                    {{ $obj->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Quitar fila --}}
                    @if(count($filas) > 1)
                        <button wire:click="quitarFila({{ $idx }})"
                            title="Quitar fila"
                            style="width:34px;height:34px;margin-top:2px;border:1px solid #fca5a5;border-radius:.45rem;background:#fff5f5;color:#ef4444;cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center;">
                            −
                        </button>
                    @else
                        <div></div>
                    @endif
                </div>
            @endforeach

            {{-- Botones: + Agregar fila y Guardar --}}
            <div style="display:flex;align-items:center;gap:10px;margin-top:10px;">
                <button wire:click="agregarFila"
                    style="display:inline-flex;align-items:center;gap:5px;padding:7px 14px;border:1px dashed #93c5fd;border-radius:.45rem;background:#eff6ff;color:#2563eb;font-size:.82rem;cursor:pointer;">
                    + Agregar empleado
                </button>

                <button wire:click="guardarAsignaciones"
                    style="display:inline-flex;align-items:center;gap:5px;padding:7px 18px;border:none;border-radius:.45rem;background:#2563eb;color:#fff;font-size:.82rem;cursor:pointer;font-weight:600;margin-left:auto;">
                    Guardar asignaciones ({{ count($selec) }} día(s))
                </button>
            </div>
        </div>

        <div class="gct-foot">
            <span style="font-size:.72rem;color:#9ca3af;">
                Las asignaciones se aplican a <b>todos los días seleccionados</b> simultáneamente.
                Luego ejecute: <code style="background:#f3f4f6;padding:1px 5px;border-radius:3px;">php artisan turnos:aplicar --fecha=YYYY-MM-DD</code>
            </span>
        </div>
    </div>

@else
    <div style="text-align:center;padding:2.5rem;color:#9ca3af;border:1px solid #e5e7eb;border-radius:.75rem;">
        Haga clic en uno o varios días del calendario para asignar turnos.<br>
        <span style="font-size:.8rem;">Puede seleccionar múltiples días y asignar el turno de una sola vez.</span>
    </div>
@endif

{{-- ── LEYENDA TURNOS ───────────────────────────────── --}}
@php $turnos = $this->getTurnos(); @endphp
@if($turnos->isNotEmpty())
    <div class="gct-leyenda">
        <span style="font-size:.73rem;color:#9ca3af;">Turnos:</span>
        @foreach($turnos as $t)
            <span class="gct-tleg"
                style="{{ $t->color ? "background-color:{$t->color}20;color:{$t->color};border:1px solid {$t->color}40;" : 'background:#f3f4f6;color:#374151;border:1px solid #e5e7eb;' }}">
                @if($t->abreviatura)<b>{{ $t->abreviatura }}</b>@endif
                {{ $t->nombre }}
                @if($t->hora_entrada)
                    <span style="opacity:.6;font-size:.65rem;">{{ substr($t->hora_entrada,0,5) }}–{{ substr($t->hora_salida,0,5) }}</span>
                @endif
            </span>
        @endforeach
    </div>
@endif
</x-filament-panels::page>
