<x-filament-panels::page>
<style>
.ri-card        { background:var(--bg-card);border-radius:.75rem;border:1px solid var(--border-color);padding:1rem 1.25rem;display:flex;flex-direction:column;gap:.2rem; }
.ri-card-val    { font-size:2rem;font-weight:700;line-height:1.1; }
.ri-card-lbl    { font-size:.75rem;color:var(--text-muted);font-weight:500;text-transform:uppercase;letter-spacing:.03em; }

.ri-table       { width:100%;border-collapse:collapse;font-size:.84rem; }
.ri-table th    { background:var(--color-primary);color:#fff;padding:8px 12px;text-align:left;font-weight:600;font-size:.78rem;text-transform:uppercase;letter-spacing:.04em; }
.ri-table th.tc { text-align:center; }
.ri-table td    { padding:7px 12px;border-bottom:1px solid var(--border-light);color:var(--text-secondary);vertical-align:middle; }
.ri-table td.tc { text-align:center; }
.ri-table tr:hover td { filter:brightness(0.97); }
.dark .ri-table tr:hover td { filter:brightness(1.05); }

.badge          { display:inline-flex;align-items:center;gap:3px;padding:2px 9px;border-radius:9999px;font-size:.74rem;font-weight:600;white-space:nowrap; }
.b-azul         { background:rgba(59, 130, 246, 0.15);color:#2563eb; }
.b-verde        { background:rgba(34, 197, 94, 0.15);color:#16a34a; }
.b-ambar        { background:rgba(245, 158, 11, 0.15);color:#d97706; }
.b-gris         { background:var(--bg-header);color:var(--text-muted); }
.dark .b-azul   { background:rgba(59, 130, 246, 0.2);color:#93c5fd; }
.dark .b-verde  { background:rgba(34, 197, 94, 0.2);color:#86efac; }
.dark .b-ambar  { background:rgba(245, 158, 11, 0.2);color:#fcd34d; }

.btn-excel  { display:inline-flex;align-items:center;gap:6px;background:#16a34a;color:#fff;padding:7px 16px;border-radius:8px;font-size:.85rem;font-weight:500;cursor:pointer;border:none;transition:background .15s; }
.btn-excel:hover  { background:#15803d; }

.tab-btn    { padding:8px 18px;border-radius:8px;font-size:.85rem;font-weight:500;cursor:pointer;border:none;background:transparent;color:var(--text-muted);transition:all .15s; }
.tab-btn.active   { background:var(--color-primary);color:#fff; }
.tab-btn:hover:not(.active) { background:var(--bg-hover); }

.objetivo-card  { background:var(--bg-card);border-radius:.75rem;border:1px solid var(--border-color);overflow:hidden;margin-bottom:.75rem; }
.objetivo-header { background:var(--bg-header);border-bottom:1px solid var(--border-color);padding:.75rem 1.25rem;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem; }
.objetivo-nombre { font-weight:700;color:var(--color-primary);font-size:.95rem; }
.objetivo-meta   { font-size:.78rem;color:var(--text-muted); }

.empty-state { padding:3rem 0;text-align:center;color:var(--text-placeholder); }
.empty-state-icon { font-size:2.5rem;margin-bottom:.75rem; }

.total-row td { background:rgba(59, 130, 246, 0.1);font-weight:700;color:var(--color-primary);border-top:2px solid var(--color-primary); }
.dark .total-row td { background:rgba(59, 130, 246, 0.2); }
</style>

<div style="display:flex;flex-direction:column;gap:1rem;">

{{-- ═══ TABS ══════════════════════════════════════════════════════ --}}
<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:.75rem 1rem;display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;justify-content:space-between;">
    <div style="display:flex;gap:.5rem;">
        <button wire:click="$set('tab','por_objetivo')" class="tab-btn {{ $tab === 'por_objetivo' ? 'active' : '' }}">📍 Por Objetivo</button>
        <button wire:click="$set('tab','global')"       class="tab-btn {{ $tab === 'global'       ? 'active' : '' }}">📊 Total Global</button>
    </div>
    <button wire:click="exportarExcel" class="btn-excel">⬇ Exportar Excel</button>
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

{{-- Cards resumen --}}
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.75rem;">
    <div class="ri-card"><span class="ri-card-val" style="color:#1e3a5f">{{ $totalObjetivos }}</span><span class="ri-card-lbl">Objetivos con elementos</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#16a34a">{{ $totalUnidades }}</span><span class="ri-card-lbl">Unidades en total</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#7c3aed">{{ $totalTipos }}</span><span class="ri-card-lbl">Registros de elementos</span></div>
</div>

@if($totalObjetivos === 0)
    <div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:3rem;text-align:center;color:#9ca3af;">
        <div style="font-size:2rem;margin-bottom:.75rem;">📦</div>
        <div style="font-size:.9rem;font-weight:500;">No hay elementos asignados a ningún objetivo todavía</div>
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
                <span class="badge b-azul">{{ $obj['tipos_elementos'] }} {{ $obj['tipos_elementos'] === 1 ? 'tipo' : 'tipos' }}</span>
                <span class="badge b-verde">{{ $obj['total_elementos'] }} unidades</span>
            </div>
        </div>
        <div style="overflow-x:auto;">
            <table class="ri-table">
                <thead>
                    <tr>
                        <th>Elemento</th>
                        <th>Descripción</th>
                        <th class="tc" style="width:90px">Cantidad</th>
                        <th>Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($obj['elementos'] as $el)
                    <tr>
                        <td class="font-medium">{{ $el['nombre'] }}</td>
                        <td class="text-gray-500 text-xs">{{ $el['descripcion'] }}</td>
                        <td class="tc"><strong style="color:#1e3a5f">{{ $el['cantidad'] }}</strong></td>
                        <td class="text-gray-400 text-xs">{{ $el['observaciones'] ?: '—' }}</td>
                    </tr>
                    @endforeach
                    <tr class="total-row">
                        <td colspan="2"><strong>Total</strong></td>
                        <td class="tc">{{ $obj['total_elementos'] }}</td>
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

{{-- Cards resumen --}}
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.75rem;">
    <div class="ri-card"><span class="ri-card-val" style="color:#1e3a5f">{{ $totalTipos }}</span><span class="ri-card-lbl">Tipos de elementos</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#16a34a">{{ $totalUnidades }}</span><span class="ri-card-lbl">Unidades totales</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#7c3aed">{{ $maxObjetivos }}</span><span class="ri-card-lbl">Máx. objetivos con un mismo elemento</span></div>
</div>

@if($totalTipos === 0)
    <div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:3rem;text-align:center;color:#9ca3af;">
        <div style="font-size:2rem;margin-bottom:.75rem;">📊</div>
        <div style="font-size:.9rem;font-weight:500;">No hay elementos cargados</div>
    </div>
@else
<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;overflow:hidden;">
    <div style="padding:.75rem 1.25rem;border-bottom:1px solid #f3f4f6;">
        <h2 style="font-weight:600;color:#1f2937;font-size:.9rem;">Todos los elementos — ordenados por cantidad</h2>
    </div>
    <div style="overflow-x:auto;">
        <table class="ri-table">
            <thead>
                <tr>
                    <th>Elemento</th>
                    <th class="tc">Cantidad Total</th>
                    <th class="tc">En # objetivos</th>
                    <th>Detalle por objetivo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($globales as $g)
                <tr>
                    <td class="font-medium">{{ $g['nombre'] }}</td>
                    <td class="tc">
                        <strong style="font-size:1rem;color:#1e3a5f">{{ $g['cantidad_total'] }}</strong>
                    </td>
                    <td class="tc">
                        <span class="badge b-azul">{{ $g['objetivos'] }}</span>
                    </td>
                    <td>
                        <div style="display:flex;flex-wrap:wrap;gap:.35rem;">
                            @foreach($g['detalle'] as $d)
                                <span class="badge b-gris">{{ $d['objetivo'] }}: {{ $d['cantidad'] }}</span>
                            @endforeach
                        </div>
                    </td>
                </tr>
                @endforeach
                <tr class="total-row">
                    <td><strong>TOTAL GENERAL</strong></td>
                    <td class="tc">{{ $totalUnidades }}</td>
                    <td class="tc">{{ $totalTipos }} tipos</td>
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
