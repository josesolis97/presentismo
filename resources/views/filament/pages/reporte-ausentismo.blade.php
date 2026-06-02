<x-filament-panels::page>

@php
    $datos   = $this->getDatos();
    $resumen = $this->getResumen($datos);
    $sectores = $this->getSectores();

    $mesesNombres = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
                     'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    $anios = range(now()->year, now()->year - 3);
@endphp

<div class="page-container">

    {{-- ═══ BARRA DE FILTROS ══════════════════════════════════════ --}}
    <div class="filter-bar">

        <div style="display:flex;align-items:center;gap:.5rem;">
            <label class="filter-label">Desde:</label>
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
            <label class="filter-label">Hasta:</label>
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
            <label class="filter-label">Sector:</label>
            <select wire:model.live="sector" class="filter-input">
                <option value="">Todos</option>
                @foreach($sectores as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
        </div>
        @endif

        <div style="margin-left:auto;">
            <button wire:click="exportarExcel" class="btn btn-success">
                ⬇ Exportar Excel
            </button>
        </div>
    </div>

    {{-- ═══ CARDS DE RESUMEN ═══════════════════════════════════════ --}}
    <div class="stats-grid-5">

        <div class="stat-card">
            <span class="stat-value" style="color:var(--color-primary)">{{ $resumen['totalEmpleados'] }}</span>
            <span class="stat-label">Empleados</span>
            <span class="stat-sub">relevados</span>
        </div>

        <div class="stat-card">
            <span class="stat-value" style="color:var(--color-danger)">{{ $resumen['totalDias'] }}</span>
            <span class="stat-label">Días ausentes</span>
        </div>

        <div class="stat-card">
            <span class="stat-value" style="color:{{ $resumen['tasaAusentismo'] >= 5 ? 'var(--color-danger)' : ($resumen['tasaAusentismo'] >= 3 ? 'var(--color-warning)' : 'var(--color-success)') }}">
                {{ $resumen['tasaAusentismo'] }}%
            </span>
            <span class="stat-label">Tasa ausentismo</span>
        </div>

        <div class="stat-card">
            <span class="stat-value" style="color:var(--color-warning)">{{ $resumen['totalTardanzas'] }}</span>
            <span class="stat-label">Tardanzas</span>
        </div>

        <div class="stat-card">
            <span class="stat-value" style="color:var(--text-muted)">{{ $resumen['diasLaborales'] }}</span>
            <span class="stat-label">Días laborales</span>
        </div>

    </div>

    {{-- ═══ TABLA ══════════════════════════════════════════════════ --}}
    <div class="card">

        <div class="card-header">
            <span class="card-title">Detalle por empleado</span>
        </div>

        @if(count($datos))
        <div class="table-wrap">
            <table class="data-table" style="min-width:680px;">
                <thead>
                    <tr>
                        <th style="width:70px">Legajo</th>
                        <th>Apellido</th>
                        <th>Nombre</th>
                        <th>Sector</th>
                        <th class="center" style="width:80px">Días Aus.</th>
                        <th class="center" style="width:60px">Vac.</th>
                        <th class="center" style="width:90px">Lic. Médica</th>
                        <th class="center" style="width:60px">ART</th>
                        <th class="center" style="width:80px">Mat./Pat.</th>
                        <th class="center" style="width:60px">Otros</th>
                        <th class="center" style="width:90px">Tardanzas</th>
                        <th class="center" style="width:90px">Min. Tard.</th>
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
                        $rowClass = $f['dias_ausencia'] >= 5 ? 'row-critico'
                                  : ($f['cant_tardanzas'] >= 3 ? 'row-alerta' : '');
                    @endphp
                    <tr class="{{ $rowClass }}">
                        <td class="font-mono text-xs" style="color:var(--text-placeholder)">{{ $f['legajo'] }}</td>
                        <td style="font-weight:500">{{ strtoupper($f['apellido']) }}</td>
                        <td>{{ $f['nombre'] }}</td>
                        <td style="font-size:.8rem;color:var(--text-muted)">{{ $f['sector'] }}</td>
                        <td class="center">
                            @if($f['dias_ausencia'] > 0)
                                <span class="badge badge-danger">{{ $f['dias_ausencia'] }}</span>
                            @else
                                <span style="color:var(--border-color)">—</span>
                            @endif
                        </td>
                        <td class="center">
                            @if(($aus['vacaciones'] ?? 0) > 0)
                                <span class="badge badge-teal">{{ $aus['vacaciones'] }}</span>
                            @else
                                <span style="color:var(--border-color)">—</span>
                            @endif
                        </td>
                        <td class="center">
                            @php $med = ($aus['licencia_medica'] ?? 0) + ($aus['enfermo'] ?? 0); @endphp
                            @if($med > 0)
                                <span class="badge badge-info">{{ $med }}</span>
                            @else
                                <span style="color:var(--border-color)">—</span>
                            @endif
                        </td>
                        <td class="center">
                            @if(($aus['art'] ?? 0) > 0)
                                <span class="badge badge-danger">{{ $aus['art'] }}</span>
                            @else
                                <span style="color:var(--border-color)">—</span>
                            @endif
                        </td>
                        <td class="center">
                            @php $matp = ($aus['maternidad'] ?? 0) + ($aus['paternidad'] ?? 0); @endphp
                            @if($matp > 0)
                                <span class="badge badge-success">{{ $matp }}</span>
                            @else
                                <span style="color:var(--border-color)">—</span>
                            @endif
                        </td>
                        <td class="center">
                            @if($otras > 0)
                                <span class="badge badge-gray">{{ $otras }}</span>
                            @else
                                <span style="color:var(--border-color)">—</span>
                            @endif
                        </td>
                        <td class="center">
                            @if($f['cant_tardanzas'] > 0)
                                <span class="badge badge-amber">{{ $f['cant_tardanzas'] }}</span>
                            @else
                                <span style="color:var(--border-color)">—</span>
                            @endif
                        </td>
                        <td class="center">
                            @if($f['min_tardanza_total'] > 0)
                                <span class="badge badge-amber">{{ $f['min_tardanza_total'] }} min</span>
                            @else
                                <span style="color:var(--border-color)">—</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="card-header" style="font-size:.75rem;color:var(--text-placeholder)">
            <span class="badge badge-danger">Ausencia</span>
            <span class="badge badge-teal">Vacaciones</span>
            <span class="badge badge-info">Lic. médica</span>
            <span class="badge badge-success">Mat./Pat.</span>
            <span class="badge badge-amber">Tardanza</span>
            <span class="badge badge-gray">Otros</span>
            <span style="margin-left:auto;">Fila roja = 5+ días ausentes · Fila amarilla = 3+ tardanzas</span>
        </div>

        @else
        <div class="empty-state">
            <div class="empty-state-icon">📭</div>
            <div style="font-size:.9rem;font-weight:500;">Sin datos para el período seleccionado</div>
        </div>
        @endif

    </div>

</div>
</x-filament-panels::page>
