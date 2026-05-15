<x-filament-panels::page>
<style>
/* ── Cards ─────────────────────────────────────────────── */
.dp-card          { background:var(--bg-card);border-radius:.75rem;border:1px solid var(--border-color);padding:1rem 1.25rem;display:flex;flex-direction:column;gap:.2rem;transition:box-shadow .15s; }
.dp-card:hover    { box-shadow:0 2px 8px rgba(0,0,0,.07); }
.dp-card-val      { font-size:2rem;font-weight:700;line-height:1.1; }
.dp-card-lbl      { font-size:.75rem;color:var(--text-muted);font-weight:500;text-transform:uppercase;letter-spacing:.03em; }
.dp-card-sub      { font-size:.72rem;color:var(--text-placeholder);margin-top:.1rem; }

/* ── Tabla ─────────────────────────────────────────────── */
.dp-table         { width:100%;border-collapse:collapse;font-size:.84rem; }
.dp-table th      { background:var(--color-primary);color:#fff;padding:8px 12px;text-align:left;font-weight:600;font-size:.78rem;text-transform:uppercase;letter-spacing:.04em; }
.dp-table th.tc   { text-align:center; }
.dp-table td      { padding:7px 12px;border-bottom:1px solid var(--border-light);color:var(--text-secondary);vertical-align:middle; }
.dp-table td.tc   { text-align:center; }
.dp-table tr:hover td { filter:brightness(0.97); }
.dark .dp-table tr:hover td { filter:brightness(1.05); }

/* Filas por nivel de alerta */
.dp-table tr.r-critico  td { background:rgba(239, 68, 68, 0.12); }
.dp-table tr.r-alerta   td { background:rgba(245, 158, 11, 0.12); }
.dark .dp-table tr.r-critico td { background:rgba(239, 68, 68, 0.2); }
.dark .dp-table tr.r-alerta td { background:rgba(245, 158, 11, 0.2); }

/* ── Badges ─────────────────────────────────────────────── */
.badge            { display:inline-flex;align-items:center;gap:3px;padding:2px 9px;border-radius:9999px;font-size:.74rem;font-weight:600;white-space:nowrap; }
.b-rojo           { background:rgba(239, 68, 68, 0.15);color:#dc2626; }
.b-verde          { background:rgba(34, 197, 94, 0.15);color:#16a34a; }
.b-azul           { background:rgba(59, 130, 246, 0.15);color:#2563eb; }
.b-ambar          { background:rgba(245, 158, 11, 0.15);color:#d97706; }
.b-gris           { background:var(--bg-header);color:var(--text-muted); }
.b-teal           { background:rgba(20, 184, 166, 0.15);color:#0d9488; }
.dark .b-rojo      { background:rgba(239, 68, 68, 0.2);color:#fca5a5; }
.dark .b-verde     { background:rgba(34, 197, 94, 0.2);color:#86efac; }
.dark .b-azul      { background:rgba(59, 130, 246, 0.2);color:#93c5fd; }
.dark .b-ambar     { background:rgba(245, 158, 11, 0.2);color:#fcd34d; }
.dark .b-teal      { background:rgba(20, 184, 166, 0.2);color:#5eead4; }

/* ── Misc ───────────────────────────────────────────────── */
.filter-input     { border:1px solid var(--border-color);border-radius:.5rem;padding:5px 10px;font-size:.85rem;background:var(--bg-card);color:var(--text-primary);outline:none; }
.filter-input:focus { border-color:var(--border-focus);box-shadow:0 0 0 2px rgba(59, 130, 246, 0.2); }
.btn-export       { display:inline-flex;align-items:center;gap:6px;background:#16a34a;color:#fff;padding:7px 16px;border-radius:8px;font-size:.85rem;font-weight:500;cursor:pointer;border:none;transition:background .15s; }
.btn-export:hover { background:#15803d; }
</style>

@php
    $datos   = $this->getDatos();
    $resumen = $this->getResumen($datos);
    $sectores = $this->getSectores();

    $mesesNombres = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
                     'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    $anios = range(now()->year, now()->year - 3);
@endphp

<div style="display:flex;flex-direction:column;gap:1rem;">

    {{-- ═══ BARRA DE FILTROS ══════════════════════════════════════ --}}
    <div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:1rem 1.25rem;display:flex;flex-wrap:wrap;align-items:center;gap:1rem;">

        <div style="display:flex;align-items:center;gap:.5rem;">
            <label style="font-size:.875rem;font-weight:500;color:#4b5563;">Desde:</label>
            <select wire:model.live="mesDesde" class="filter-input">
                @foreach($mesesNombres as $n => $nombre)
                    @if($n > 0) <option value="{{ $n }}">{{ $nombre }}</option> @endif
                @endforeach
            </select>
            <select wire:model.live="anioDesde" class="filter-input">
                @foreach($anios as $a)
                    <option value="{{ $a }}">{{ $a }}</option>
                @endforeach
            </select>
        </div>

        <div style="display:flex;align-items:center;gap:.5rem;">
            <label style="font-size:.875rem;font-weight:500;color:#4b5563;">Hasta:</label>
            <select wire:model.live="mesHasta" class="filter-input">
                @foreach($mesesNombres as $n => $nombre)
                    @if($n > 0) <option value="{{ $n }}">{{ $nombre }}</option> @endif
                @endforeach
            </select>
            <select wire:model.live="anioHasta" class="filter-input">
                @foreach($anios as $a)
                    <option value="{{ $a }}">{{ $a }}</option>
                @endforeach
            </select>
        </div>

        @if(count($sectores))
        <div style="display:flex;align-items:center;gap:.5rem;">
            <label style="font-size:.875rem;font-weight:500;color:#4b5563;">Sector:</label>
            <select wire:model.live="sector" class="filter-input">
                <option value="">Todos</option>
                @foreach($sectores as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
        </div>
        @endif

        <div style="margin-left:auto;">
            <button wire:click="exportarExcel" class="btn-export">
                ⬇ Exportar Excel
            </button>
        </div>
    </div>

    {{-- ═══ CARDS DE RESUMEN ═══════════════════════════════════════ --}}
    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:.75rem;">

        <div class="dp-card">
            <span class="dp-card-val" style="color:#1e3a5f">{{ $resumen['totalEmpleados'] }}</span>
            <span class="dp-card-lbl">Empleados</span>
            <span class="dp-card-sub">relevados</span>
        </div>

        <div class="dp-card">
            <span class="dp-card-val" style="color:#dc2626">{{ $resumen['totalDias'] }}</span>
            <span class="dp-card-lbl">Días ausentes</span>
        </div>

        <div class="dp-card">
            <span class="dp-card-val" style="color:{{ $resumen['tasaAusentismo'] >= 5 ? '#dc2626' : ($resumen['tasaAusentismo'] >= 3 ? '#d97706' : '#16a34a') }}">
                {{ $resumen['tasaAusentismo'] }}%
            </span>
            <span class="dp-card-lbl">Tasa ausentismo</span>
        </div>

        <div class="dp-card">
            <span class="dp-card-val" style="color:#d97706">{{ $resumen['totalTardanzas'] }}</span>
            <span class="dp-card-lbl">Tardanzas</span>
        </div>

        <div class="dp-card">
            <span class="dp-card-val" style="color:#6b7280">{{ $resumen['diasLaborales'] }}</span>
            <span class="dp-card-lbl">Días laborales</span>
        </div>

    </div>

    {{-- ═══ TABLA ══════════════════════════════════════════════════ --}}
    <div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;overflow:hidden;">

            <div style="padding:.75rem 1.25rem;border-bottom:1px solid #f3f4f6;">
                <h2 style="font-weight:600;color:#1f2937;font-size:.9rem;">Detalle por empleado</h2>
            </div>

            @if(count($datos))
            <div style="overflow-x:auto;">
                <table class="dp-table">
                    <thead>
                        <tr>
                            <th style="width:70px">Legajo</th>
                            <th>Apellido</th>
                            <th>Nombre</th>
                            <th>Sector</th>
                            <th class="tc" style="width:80px">Días Aus.</th>
                            <th class="tc" style="width:60px">Vac.</th>
                            <th class="tc" style="width:90px">Lic. Médica</th>
                            <th class="tc" style="width:60px">ART</th>
                            <th class="tc" style="width:80px">Mat./Pat.</th>
                            <th class="tc" style="width:60px">Otros</th>
                            <th class="tc" style="width:90px">Tardanzas</th>
                            <th class="tc" style="width:90px">Min. Tard.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($datos as $f)
                        @php
                            $aus   = $f['ausencias_por_tipo'];
                            $otras = max(0, array_sum($aus)
                                - ($aus['vacaciones'] ?? 0)
                                - ($aus['licencia_medica'] ?? 0)
                                - ($aus['art'] ?? 0)
                                - ($aus['maternidad'] ?? 0)
                                - ($aus['paternidad'] ?? 0));
                            $rowClass = $f['dias_ausencia'] >= 5 ? 'r-critico'
                                      : ($f['cant_tardanzas'] >= 3 ? 'r-alerta' : '');
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td class="font-mono text-xs text-gray-400">{{ $f['legajo'] }}</td>
                            <td class="font-medium">{{ strtoupper($f['apellido']) }}</td>
                            <td>{{ $f['nombre'] }}</td>
                            <td class="text-gray-500 text-xs">{{ $f['sector'] }}</td>
                            <td class="tc">
                                @if($f['dias_ausencia'] > 0)
                                    <span class="badge b-rojo">{{ $f['dias_ausencia'] }}</span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="tc">
                                @if(($aus['vacaciones'] ?? 0) > 0)
                                    <span class="badge b-teal">{{ $aus['vacaciones'] }}</span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="tc">
                                @php $med = ($aus['licencia_medica'] ?? 0) + ($aus['enfermo'] ?? 0); @endphp
                                @if($med > 0)
                                    <span class="badge b-azul">{{ $med }}</span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="tc">
                                @if(($aus['art'] ?? 0) > 0)
                                    <span class="badge b-rojo">{{ $aus['art'] }}</span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="tc">
                                @php $matp = ($aus['maternidad'] ?? 0) + ($aus['paternidad'] ?? 0); @endphp
                                @if($matp > 0)
                                    <span class="badge b-verde">{{ $matp }}</span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="tc">
                                @if($otras > 0)
                                    <span class="badge b-gris">{{ $otras }}</span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="tc">
                                @if($f['cant_tardanzas'] > 0)
                                    <span class="badge b-ambar">{{ $f['cant_tardanzas'] }}</span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="tc">
                                @if($f['min_tardanza_total'] > 0)
                                    <span class="badge b-ambar">{{ $f['min_tardanza_total'] }} min</span>
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:.75rem 1.25rem;border-top:1px solid #f3f4f6;display:flex;flex-wrap:wrap;align-items:center;gap:.75rem;font-size:.75rem;color:#9ca3af;">
                <span class="badge b-rojo">Ausencia</span>
                <span class="badge b-teal">Vacaciones</span>
                <span class="badge b-azul">Lic. médica</span>
                <span class="badge b-verde">Mat./Pat.</span>
                <span class="badge b-ambar">Tardanza</span>
                <span class="badge b-gris">Otros</span>
                <span style="margin-left:auto;">Fila roja = 5+ días ausentes · Fila amarilla = 3+ tardanzas</span>
            </div>

            @else
            <div style="padding:4rem 0;text-align:center;color:#9ca3af;">
                <div style="font-size:2.5rem;margin-bottom:.75rem;">📭</div>
                <div style="font-size:.9rem;font-weight:500;">Sin datos para el período seleccionado</div>
            </div>
            @endif

    </div>{{-- fin tabla --}}

</div>
</x-filament-panels::page>
