<x-filament-panels::page>
<style>
/* ── Cards ─────────────────────────────────────────────── */
.dp-card          { background:var(--bg-card);border-radius:.75rem;border:1px solid var(--border-color);padding:1rem 1.25rem;display:flex;flex-direction:column;gap:.2rem;transition:box-shadow .15s; }
.dp-card:hover    { box-shadow:0 2px 8px rgba(0,0,0,.07); }
.dp-card-val      { font-size:2rem;font-weight:700;line-height:1.1; }
.dp-card-lbl      { font-size:.75rem;color:var(--text-muted);font-weight:500;text-transform:uppercase;letter-spacing:.03em; }
.dp-card-sub      { font-size:.72rem;color:var(--text-placeholder);margin-top:.1rem; }

/* ── Tabs ───────────────────────────────────────────────── */
.tab-bar          { display:flex;gap:.375rem;flex-wrap:wrap; }
.tab-btn          { padding:5px 14px;border-radius:9999px;font-size:.8rem;font-weight:500;cursor:pointer;border:1px solid var(--border-color);background:var(--bg-card);color:var(--text-secondary);transition:all .15s;white-space:nowrap; }
.tab-btn:hover:not(.active) { background:var(--bg-hover); }
.tab-btn.t-todos.active      { background:var(--color-primary);color:#fff;border-color:var(--color-primary); }
.tab-btn.t-presente.active   { background:var(--color-success);border-color:var(--color-success);color:#fff; }
.tab-btn.t-vacaciones.active { background:#0d9488;border-color:#0d9488;color:#fff; }
.tab-btn.t-licencia.active   { background:var(--color-info);border-color:var(--color-info);color:#fff; }
.tab-btn.t-ausente.active    { background:var(--color-danger);border-color:var(--color-danger);color:#fff; }
.tab-btn.t-sin_fichar.active { background:var(--text-muted);border-color:var(--text-muted);color:#fff; }

/* ── Tabla ─────────────────────────────────────────────── */
.dp-table         { width:100%;border-collapse:collapse;font-size:.84rem; }
.dp-table th      { background:var(--color-primary);color:#fff;padding:8px 12px;text-align:left;font-weight:600;font-size:.78rem;text-transform:uppercase;letter-spacing:.04em; }
.dp-table th.tc   { text-align:center; }
.dp-table td      { padding:7px 12px;border-bottom:1px solid var(--border-light);color:var(--text-secondary);vertical-align:middle; }
.dp-table td.tc   { text-align:center; }

/* Filas por tipo */
.dp-table tr.r-presente   td { background:rgba(34, 197, 94, 0.08); }
.dp-table tr.r-vacaciones td { background:rgba(13, 148, 136, 0.08); }
.dp-table tr.r-licencia   td { background:rgba(37, 99, 235, 0.08); }
.dp-table tr.r-ausente    td { background:rgba(239, 68, 68, 0.08); }
.dp-table tr.r-sin_fichar td { background:var(--bg-hover);color:var(--text-placeholder); }
.dp-table tr.r-tardanza   td { background:rgba(217, 119, 6, 0.08); }
.dp-table tr:hover td        { filter:brightness(0.97); }
.dark .dp-table tr:hover td  { filter:brightness(1.05); }

/* Separador de grupo */
.dp-table tr.grupo-sep td { background:var(--bg-header);font-size:.72rem;font-weight:700;color:var(--text-muted);padding:5px 12px;letter-spacing:.06em;text-transform:uppercase;border-bottom:none; }

/* ── Badges ─────────────────────────────────────────────── */
.badge            { display:inline-flex;align-items:center;gap:3px;padding:2px 9px;border-radius:9999px;font-size:.74rem;font-weight:600;white-space:nowrap; }
.b-presente       { background:rgba(34, 197, 94, 0.2);color:#166534; }
.b-vacaciones     { background:rgba(20, 184, 166, 0.2);color:#0f766e; }
.b-licencia       { background:rgba(59, 130, 246, 0.2);color:#1d4ed8; }
.b-ausente        { background:rgba(239, 68, 68, 0.2);color:#991b1b; }
.b-sin            { background:var(--bg-header);color:var(--text-muted); }
.b-tardanza       { background:rgba(245, 158, 11, 0.2);color:#92400e; }

/* ── Misc ───────────────────────────────────────────────── */
.filter-input     { border:1px solid var(--border-color);border-radius:.5rem;padding:5px 10px;font-size:.85rem;background:var(--bg-card);color:var(--text-primary);outline:none; }
.filter-input:focus { border-color:var(--border-focus);box-shadow:0 0 0 2px rgba(59, 130, 246, 0.2); }

/* Dark mode overrides */
.dark .dp-card { background:var(--bg-card);border-color:var(--border-color); }
.dark .b-presente { background:rgba(34, 197, 94, 0.2);color:#86efac; }
.dark .b-vacaciones { background:rgba(20, 184, 166, 0.2);color:#5eead4; }
.dark .b-licencia { background:rgba(59, 130, 246, 0.2);color:#93c5fd; }
.dark .b-ausente { background:rgba(239, 68, 68, 0.2);color:#fca5a5; }
.dark .b-sin { background:rgba(100, 116, 139, 0.3);color:#cbd5e1; }
.dark .b-tardanza { background:rgba(245, 158, 11, 0.2);color:#fcd34d; }
.dark .dp-table tr.r-presente td { background:rgba(34, 197, 94, 0.15); }
.dark .dp-table tr.r-vacaciones td { background:rgba(20, 184, 166, 0.15); }
.dark .dp-table tr.r-licencia td { background:rgba(59, 130, 246, 0.15); }
.dark .dp-table tr.r-ausente td { background:rgba(239, 68, 68, 0.15); }
.dark .dp-table tr.r-tardanza td { background:rgba(245, 158, 11, 0.15); }
</style>

@php
    $stats    = $this->getEstadisticas();
    $datos    = $this->getDatos();
    $sectores = $this->getSectores();

    $grupoLabels = [
        'presente'   => '✓ Presentes',
        'vacaciones' => '🌴 Vacaciones',
        'licencia'   => '📋 Licencias',
        'ausente'    => '✕ Ausentes',
        'sin_fichar' => '? Sin fichar',
    ];
    $tabs = [
        'todos'      => 'Todos ('  . count($datos) . ')',
        'presente'   => 'Presentes ('  . $stats['presentes'] . ')',
        'vacaciones' => 'Vacaciones (' . $stats['vacaciones'] . ')',
        'licencia'   => 'Licencias ('  . $stats['licencias'] . ')',
        'ausente'    => 'Ausentes ('   . $stats['ausentes'] . ')',
        'sin_fichar' => 'Sin fichar (' . $stats['sinFichar'] . ')',
    ];
@endphp

<div class="space-y-4">

    {{-- ═══ BARRA DE FILTROS ══════════════════════════════════════ --}}
    <div class="bg-white rounded-xl border border-gray-200 px-5 py-4 flex flex-wrap items-center gap-4">

        {{-- Fecha --}}
        <div class="flex items-center gap-2">
            <label class="text-sm font-medium text-gray-600">📅 Fecha:</label>
            <input type="date" wire:model.live="fecha"
                class="filter-input">
        </div>

        {{-- Sector --}}
        @if(count($sectores))
        <div class="flex items-center gap-2">
            <label class="text-sm font-medium text-gray-600">Sector:</label>
            <select wire:model.live="sector" class="filter-input">
                <option value="">Todos</option>
                @foreach($sectores as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
        </div>
        @endif

        {{-- Título del día --}}
        <div class="ml-auto text-sm font-semibold text-gray-500 hidden md:block">
            {{ Carbon\Carbon::parse($this->fecha)->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY') }}
        </div>
    </div>

    {{-- ═══ CARDS DE ESTADÍSTICAS ════════════════════════════════ --}}
    <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:.75rem;">

        <div class="dp-card">
            <span class="dp-card-val" style="color:#16a34a">{{ $stats['presentes'] }}</span>
            <span class="dp-card-lbl">Presentes</span>
            <span class="dp-card-sub">de {{ $stats['totalActivos'] }}</span>
        </div>

        <div class="dp-card">
            <span class="dp-card-val" style="color:#0d9488">{{ $stats['vacaciones'] }}</span>
            <span class="dp-card-lbl">Vacaciones</span>
        </div>

        <div class="dp-card">
            <span class="dp-card-val" style="color:#2563eb">{{ $stats['licencias'] }}</span>
            <span class="dp-card-lbl">Licencias</span>
        </div>

        <div class="dp-card">
            <span class="dp-card-val" style="color:#dc2626">{{ $stats['ausentes'] }}</span>
            <span class="dp-card-lbl">Ausentes</span>
        </div>

        <div class="dp-card">
            <span class="dp-card-val" style="color:#6b7280">{{ $stats['sinFichar'] }}</span>
            <span class="dp-card-lbl">Sin fichar</span>
        </div>

        <div class="dp-card">
            <span class="dp-card-val" style="color:#d97706">{{ $stats['conTardanza'] }}</span>
            <span class="dp-card-lbl">Con tardanza</span>
        </div>

        <div class="dp-card">
            <span class="dp-card-val"
                style="color:{{ $stats['porcentaje'] >= 90 ? '#16a34a' : ($stats['porcentaje'] >= 75 ? '#d97706' : '#dc2626') }}">
                {{ $stats['porcentaje'] }}%
            </span>
            <span class="dp-card-lbl">% Presentismo</span>
        </div>

    </div>

    {{-- ═══ TABLA ══════════════════════════════════════════════════ --}}
    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">

        {{-- Header con tabs --}}
        <div class="px-5 py-3 border-b border-gray-100 flex flex-wrap items-center gap-3">
            <div class="tab-bar">
                @foreach($tabs as $key => $label)
                <button wire:click="$set('filtro', '{{ $key }}')"
                    class="tab-btn t-{{ $key }} {{ $this->filtro === $key ? 'active' : '' }}">
                    {{ $label }}
                </button>
                @endforeach
            </div>
        </div>

        @if(count($datos))
        <div class="overflow-x-auto">
            <table class="dp-table">
                <thead>
                    <tr>
                        <th style="width:80px">Legajo</th>
                        <th>Apellido y Nombre</th>
                        <th>Sector</th>
                        <th>Turno</th>
                        <th class="tc" style="width:110px">Horario prog.</th>
                        <th class="tc" style="width:160px">Estado / Tipo</th>
                        <th class="tc" style="width:100px">Tardanza</th>
                    </tr>
                </thead>
                <tbody>
                    @php $grupoActual = null; @endphp

                    @foreach($datos as $fila)
                    @php
                        // Separador de grupo solo en vista "todos"
                        if ($this->filtro === 'todos' && $fila['tipo'] !== $grupoActual) {
                            $grupoActual = $fila['tipo'];
                            $mostrarSep  = true;
                        } else {
                            $mostrarSep = false;
                        }

                        // Clase de fila
                        $rowClass = 'r-' . $fila['tipo'];
                        if ($fila['tipo'] === 'presente' && $fila['tardanza'] > 0) {
                            $rowClass = 'r-tardanza';
                        }
                    @endphp

                    {{-- Separador de grupo --}}
                    @if($mostrarSep)
                    <tr class="grupo-sep">
                        <td colspan="7">{{ $grupoLabels[$fila['tipo']] ?? $fila['tipo'] }}</td>
                    </tr>
                    @endif

                    <tr class="{{ $rowClass }}">
                        {{-- Legajo --}}
                        <td class="font-mono text-xs text-gray-400">{{ $fila['legajo'] }}</td>

                        {{-- Nombre --}}
                        <td class="font-medium">
                            {{ strtoupper($fila['apellido']) }}, {{ $fila['nombre'] }}
                        </td>

                        {{-- Sector --}}
                        <td class="text-gray-500 text-xs">{{ $fila['sector'] }}</td>

                        {{-- Turno --}}
                        <td class="text-gray-500 text-xs">{{ $fila['turno'] }}</td>

                        {{-- Horario programado --}}
                        <td class="tc text-xs font-mono text-gray-500">
                            @if($fila['hora_entrada'])
                                {{ $fila['hora_entrada'] }} – {{ $fila['hora_salida'] }}
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>

                        {{-- Estado / Tipo --}}
                        <td class="tc">
                            @if($fila['tipo'] === 'presente')
                                <span class="badge b-presente">✓ {{ $fila['subtipo'] }}</span>
                            @elseif($fila['tipo'] === 'vacaciones')
                                <span class="badge b-vacaciones">🌴 {{ $fila['subtipo'] }}</span>
                            @elseif($fila['tipo'] === 'licencia')
                                <span class="badge b-licencia">📋 {{ $fila['subtipo'] }}</span>
                            @elseif($fila['tipo'] === 'ausente')
                                <span class="badge b-ausente">✕ {{ $fila['subtipo'] }}</span>
                            @else
                                <span class="badge b-sin">? {{ $fila['subtipo'] }}</span>
                            @endif
                        </td>

                        {{-- Tardanza --}}
                        <td class="tc">
                            @if($fila['tardanza'] > 0)
                                <span class="badge b-tardanza">
                                    {{ $fila['tardanza'] }} min
                                    @if($fila['justificado'])
                                        <span class="text-green-700" title="Justificado">✓</span>
                                    @endif
                                </span>
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Leyenda --}}
        <div class="px-5 py-3 border-t border-gray-100 flex flex-wrap items-center gap-3 text-xs text-gray-400">
            <span class="badge b-presente">✓ Presente</span>
            <span class="badge b-vacaciones">🌴 Vacaciones</span>
            <span class="badge b-licencia">📋 Licencia</span>
            <span class="badge b-ausente">✕ Ausente</span>
            <span class="badge b-sin">? Sin fichar</span>
            <span class="badge b-tardanza">Tardanza</span>
            <span class="ml-auto">Filas ordenadas por estado → apellido</span>
        </div>

        @else
            <div class="py-16 text-center text-gray-400">
                <div class="text-4xl mb-3">📭</div>
                <div class="text-base font-medium">Sin registros para este día</div>
                <div class="text-sm mt-1">
                    {{ Carbon\Carbon::parse($this->fecha)->locale('es')->isoFormat('dddd D [de] MMMM') }}
                    @if($this->filtro !== 'todos') — filtro: {{ $this->filtro }} @endif
                </div>
            </div>
        @endif
    </div>

</div>
</x-filament-panels::page>
