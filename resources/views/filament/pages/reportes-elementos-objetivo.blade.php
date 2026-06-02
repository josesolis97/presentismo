<x-filament-panels::page>

<div class="page-container">

{{-- ═══ TABS + EXPORT ══════════════════════════════════════════════ --}}
<div class="tabs-bar">
    <div class="tab-bar">
        <button wire:click="$set('tab','por_objetivo')" class="tab-btn {{ $tab === 'por_objetivo' ? 'active' : '' }}">📍 Por Objetivo</button>
        <button wire:click="$set('tab','global')"       class="tab-btn {{ $tab === 'global'       ? 'active' : '' }}">📊 Total Global</button>
    </div>
    <button wire:click="exportarExcel" class="btn btn-success">⬇ Exportar Excel</button>
</div>

{{-- ═══ POR OBJETIVO ═══════════════════════════════════════════════ --}}
@if($tab === 'por_objetivo')
@php
    $datos          = $this->getDatosPorObjetivo();
    $totalObjetivos = count($datos);
    $totalTipos     = collect($datos)->sum('tipos_elementos');
    $totalUnidades  = collect($datos)->sum('total_elementos');
    $conMasItems    = collect($datos)->sortByDesc('total_elementos')->first();
@endphp

<div class="stats-grid-3">
    <div class="stat-card"><span class="stat-value" style="color:var(--color-primary)">{{ $totalObjetivos }}</span><span class="stat-label">Objetivos con elementos</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--color-success)">{{ $totalUnidades }}</span><span class="stat-label">Unidades en total</span></div>
    <div class="stat-card"><span class="stat-value" style="color:#7c3aed">{{ $totalTipos }}</span><span class="stat-label">Registros de elementos</span></div>
</div>

@if($totalObjetivos === 0)
    <div class="card">
        <div class="empty-state">
            <div class="empty-state-icon">📦</div>
            <div>No hay elementos asignados a ningún objetivo todavía</div>
        </div>
    </div>
@else
    @foreach($datos as $obj)
    <div class="objetivo-card">
        <div class="objetivo-header">
            <div>
                <div class="objetivo-nombre">{{ $obj['objetivo'] }}</div>
                <div class="objetivo-meta">
                    @if($obj['codigo'] !== '—') Cód. {{ $obj['codigo'] }} · @endif
                    {{ $obj['empresa'] }}
                </div>
            </div>
            <div style="display:flex;gap:.5rem;align-items:center;">
                <span class="badge badge-info">{{ $obj['tipos_elementos'] }} {{ $obj['tipos_elementos'] === 1 ? 'tipo' : 'tipos' }}</span>
                <span class="badge badge-success">{{ $obj['total_elementos'] }} unidades</span>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Elemento</th>
                        <th>Descripción</th>
                        <th class="center" style="width:90px">Cantidad</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($obj['elementos'] as $el)
                    <tr>
                        <td style="font-weight:500">{{ $el['nombre'] }}</td>
                        <td style="font-size:.8rem;color:var(--text-muted)">{{ $el['descripcion'] }}</td>
                        <td class="center"><strong style="color:var(--color-primary)">{{ $el['cantidad'] }}</strong></td>
                        <td style="font-size:.78rem;color:var(--text-placeholder)">{{ $el['observaciones'] ?: '—' }}</td>
                    </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="2"><strong>Total</strong></td>
                        <td class="center">{{ $obj['total_elementos'] }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    @endforeach
@endif
@endif

{{-- ═══ TOTAL GLOBAL ════════════════════════════════════════════════ --}}
@if($tab === 'global')
@php
    $globales       = $this->getDatosTotalesGlobales();
    $totalTipos     = count($globales);
    $totalUnidades  = collect($globales)->sum('cantidad_total');
    $maxObjetivos   = collect($globales)->max('objetivos') ?? 0;
@endphp

<div class="stats-grid-3">
    <div class="stat-card"><span class="stat-value" style="color:var(--color-primary)">{{ $totalTipos }}</span><span class="stat-label">Tipos de elementos</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--color-success)">{{ $totalUnidades }}</span><span class="stat-label">Unidades totales</span></div>
    <div class="stat-card"><span class="stat-value" style="color:#7c3aed">{{ $maxObjetivos }}</span><span class="stat-label">Máx. objetivos con un mismo elemento</span></div>
</div>

@if($totalTipos === 0)
    <div class="card">
        <div class="empty-state">
            <div class="empty-state-icon">📊</div>
            <div>No hay elementos cargados</div>
        </div>
    </div>
@else
<div class="card">
    <div class="card-header">
        <span class="card-title">Todos los elementos — ordenados por cantidad</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Elemento</th>
                    <th class="center">Cantidad Total</th>
                    <th class="center">En # objetivos</th>
                    <th>Detalle por objetivo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($globales as $g)
                <tr>
                    <td style="font-weight:500">{{ $g['nombre'] }}</td>
                    <td class="center">
                        <strong style="font-size:1rem;color:var(--color-primary)">{{ $g['cantidad_total'] }}</strong>
                    </td>
                    <td class="center">
                        <span class="badge badge-info">{{ $g['objetivos'] }}</span>
                    </td>
                    <td>
                        <div style="display:flex;flex-wrap:wrap;gap:.35rem;">
                            @foreach($g['detalle'] as $d)
                                <span class="badge badge-gray">{{ $d['objetivo'] }}: {{ $d['cantidad'] }}</span>
                            @endforeach
                        </div>
                    </td>
                </tr>
                @endforeach
                <tr class="total-row">
                    <td><strong>TOTAL GENERAL</strong></td>
                    <td class="center">{{ $totalUnidades }}</td>
                    <td class="center">{{ $totalTipos }} tipos</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endif
@endif

</div>
</x-filament-panels::page>
