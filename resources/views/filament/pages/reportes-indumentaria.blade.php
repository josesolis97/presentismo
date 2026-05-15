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
.ri-table tr.r-critico td { background:rgba(239, 68, 68, 0.12); }
.ri-table tr.r-vencida  td { background:rgba(239, 68, 68, 0.12); }
.ri-table tr.r-ok       td { background:rgba(34, 197, 94, 0.08); }
.dark .ri-table tr.r-critico td { background:rgba(239, 68, 68, 0.2); }
.dark .ri-table tr.r-vencida  td { background:rgba(239, 68, 68, 0.2); }
.dark .ri-table tr.r-ok       td { background:rgba(34, 197, 94, 0.15); }

.badge          { display:inline-flex;align-items:center;gap:3px;padding:2px 9px;border-radius:9999px;font-size:.74rem;font-weight:600;white-space:nowrap; }
.b-rojo         { background:rgba(239, 68, 68, 0.15);color:#dc2626; }
.b-verde        { background:rgba(34, 197, 94, 0.15);color:#16a34a; }
.b-azul         { background:rgba(59, 130, 246, 0.15);color:#2563eb; }
.b-ambar        { background:rgba(245, 158, 11, 0.15);color:#d97706; }
.b-gris         { background:var(--bg-header);color:var(--text-muted); }
.dark .b-rojo   { background:rgba(239, 68, 68, 0.2);color:#fca5a5; }
.dark .b-verde  { background:rgba(34, 197, 94, 0.2);color:#86efac; }
.dark .b-azul   { background:rgba(59, 130, 246, 0.2);color:#93c5fd; }
.dark .b-ambar  { background:rgba(245, 158, 11, 0.2);color:#fcd34d; }

.filter-input   { border:1px solid var(--border-color);border-radius:.5rem;padding:5px 10px;font-size:.85rem;background:var(--bg-card);color:var(--text-primary);outline:none; }
.filter-input:focus { border-color:var(--border-focus);box-shadow:0 0 0 2px rgba(59, 130, 246, 0.2); }
.filter-input[type="date"] { min-width:140px; }
.filter-input select { max-width:220px; }

.btn-excel  { display:inline-flex;align-items:center;gap:6px;background:#16a34a;color:#fff;padding:7px 16px;border-radius:8px;font-size:.85rem;font-weight:500;cursor:pointer;border:none;transition:background .15s; }
.btn-excel:hover  { background:#15803d; }
.btn-print  { display:inline-flex;align-items:center;gap:6px;background:var(--color-primary);color:#fff;padding:7px 16px;border-radius:8px;font-size:.85rem;font-weight:500;cursor:pointer;border:none;text-decoration:none;transition:background .15s; }
.btn-print:hover  { background:#1e40af; }
.btn-cargo  { display:inline-flex;align-items:center;gap:6px;background:#7c3aed;color:#fff;padding:7px 16px;border-radius:8px;font-size:.85rem;font-weight:500;cursor:pointer;border:none;text-decoration:none;transition:background .15s; }
.btn-cargo:hover  { background:#6d28d9; }

.tab-btn    { padding:8px 18px;border-radius:8px;font-size:.85rem;font-weight:500;cursor:pointer;border:none;background:transparent;color:var(--text-muted);transition:all .15s; }
.tab-btn.active   { background:var(--color-primary);color:#fff; }
.tab-btn:hover:not(.active) { background:var(--bg-hover); }

.empty-state { padding:3rem 0;text-align:center;color:var(--text-placeholder); }
.empty-state-icon { font-size:2.5rem;margin-bottom:.75rem; }
</style>

@php
    $empleados = $this->getEmpleados();
@endphp

<div style="display:flex;flex-direction:column;gap:1rem;">

{{-- TABS --}}
<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:.75rem 1rem;display:flex;gap:.5rem;flex-wrap:wrap;">
    <button wire:click="$set('tab','stock')"      class="tab-btn {{ $tab === 'stock'      ? 'active' : '' }}">📦 Stock Actual</button>
    <button wire:click="$set('tab','articulos')"  class="tab-btn {{ $tab === 'articulos'  ? 'active' : '' }}">📊 Por Artículo</button>
    <button wire:click="$set('tab','entregas')"   class="tab-btn {{ $tab === 'entregas'   ? 'active' : '' }}">📋 Entregas</button>
    <button wire:click="$set('tab','pendientes')" class="tab-btn {{ $tab === 'pendientes' ? 'active' : '' }}">⏳ Pendientes de Devolución</button>
    <button wire:click="$set('tab','historial')"  class="tab-btn {{ $tab === 'historial'  ? 'active' : '' }}">👤 Historial por Empleado</button>
</div>

{{-- FILTROS --}}
<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:1rem 1.25rem;display:flex;flex-wrap:wrap;align-items:center;gap:1rem;">

    @if(in_array($tab, ['entregas', 'historial']))
    <div style="display:flex;align-items:center;gap:.5rem;">
        <label style="font-size:.875rem;font-weight:500;color:#4b5563;">Desde:</label>
        <input type="date" wire:model.live="fechaDesde" class="filter-input">
    </div>
    <div style="display:flex;align-items:center;gap:.5rem;">
        <label style="font-size:.875rem;font-weight:500;color:#4b5563;">Hasta:</label>
        <input type="date" wire:model.live="fechaHasta" class="filter-input">
    </div>
    @endif

    @if(in_array($tab, ['entregas', 'pendientes', 'historial']))
    <div style="display:flex;align-items:center;gap:.5rem;">
        <label style="font-size:.875rem;font-weight:500;color:#4b5563;">Empleado:</label>
        <select wire:model.live="empleadoId" class="filter-input" style="max-width:260px;">
            <option value="">— Todos —</option>
            @foreach($empleados as $id => $nombre)
                <option value="{{ $id }}">{{ $nombre }}</option>
            @endforeach
        </select>
    </div>
    @endif

    <div style="margin-left:auto;display:flex;gap:.5rem;flex-wrap:wrap;">
        @if($tab === 'stock')
            <button wire:click="exportarStockExcel" class="btn-excel">⬇ Excel Stock</button>
        @elseif($tab === 'articulos')
            <button wire:click="exportarPorArticuloExcel" class="btn-excel">⬇ Excel Artículos</button>
        @elseif($tab === 'entregas')
            <button wire:click="exportarEntregasExcel" class="btn-excel">⬇ Excel Entregas</button>
        @elseif($tab === 'pendientes')
            <button wire:click="exportarPendientesExcel" class="btn-excel">⬇ Excel Pendientes</button>
        @elseif($tab === 'historial')
            <button wire:click="exportarHistorialExcel" class="btn-excel">⬇ Excel Historial</button>
        @endif

        @if($tab === 'historial' && $empleadoId)
            <a href="{{ route('indumentaria.cargo', $empleadoId) }}" target="_blank" class="btn-cargo">🖨 Imprimir Cargo</a>
        @endif
    </div>
</div>

{{-- CONTENIDO POR TAB --}}

{{-- STOCK --}}
@if($tab === 'stock')
@php $stock = $this->getDatosStock(); @endphp

@php
    $totalArticulos = count($stock);
    $criticos       = collect($stock)->where('critico', true)->count();
    $totalStock     = collect($stock)->sum('stock_actual');
    $totalPendientes = collect($stock)->sum('pendientes');
@endphp
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.75rem;">
    <div class="ri-card"><span class="ri-card-val" style="color:#1e3a5f">{{ $totalArticulos }}</span><span class="ri-card-lbl">Artículos</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#16a34a">{{ $totalStock }}</span><span class="ri-card-lbl">Unidades en Stock</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#d97706">{{ $totalPendientes }}</span><span class="ri-card-lbl">Pendientes Dev.</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:{{ $criticos ? '#dc2626' : '#16a34a' }}">{{ $criticos }}</span><span class="ri-card-lbl">Stock Bajo</span></div>
</div>

<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;overflow:hidden;">
    <div style="padding:.75rem 1.25rem;border-bottom:1px solid #f3f4f6;">
        <h2 style="font-weight:600;color:#1f2937;font-size:.9rem;">Estado del stock por artículo</h2>
    </div>
    @if(count($stock))
    <div style="overflow-x:auto;">
        <table class="ri-table">
            <thead>
                <tr>
                    <th>Artículo</th>
                    <th>Categoría</th>
                    <th class="tc">Condición</th>
                    <th class="tc">Talla</th>
                    <th class="tc">Stock Actual</th>
                    <th class="tc">Stock Mínimo</th>
                    <th class="tc">Total Entregas</th>
                    <th class="tc">Pend. Dev.</th>
                    <th class="tc">Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stock as $s)
                <tr class="{{ $s['critico'] ? 'r-critico' : '' }}">
                    <td class="font-medium">{{ $s['nombre'] }}</td>
                    <td><span class="badge b-azul">{{ $s['categoria'] }}</span></td>
                    <td class="tc">
                        <span class="badge {{ $s['condicion'] === 'Nuevo' ? 'b-verde' : 'b-ambar' }}">
                            {{ $s['condicion'] === 'Nuevo' ? '✨' : '🔄' }} {{ $s['condicion'] }}
                        </span>
                    </td>
                    <td class="tc text-gray-500 text-xs">{{ $s['talla'] }}</td>
                    <td class="tc"><strong style="color:{{ $s['critico'] ? '#dc2626' : '#16a34a' }}">{{ $s['stock_actual'] }}</strong></td>
                    <td class="tc text-gray-400 text-xs">{{ $s['stock_minimo'] }}</td>
                    <td class="tc text-gray-500">{{ $s['entregas_totales'] }}</td>
                    <td class="tc">
                        @if($s['pendientes'] > 0)
                            <span class="badge b-ambar">{{ $s['pendientes'] }}</span>
                        @else
                            <span class="text-gray-300">—</span>
                        @endif
                    </td>
                    <td class="tc">
                        @if($s['critico'])
                            <span class="badge b-rojo">⚠ Stock bajo</span>
                        @else
                            <span class="badge b-verde">✓ OK</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
        <div class="empty-state"><div class="empty-state-icon">📦</div><div>No hay artículos cargados</div></div>
    @endif
</div>
@endif

{{-- POR ARTÍCULO --}}
@if($tab === 'articulos')
@php $articulos = $this->getDatosPorArticulo(); @endphp

@php
    $totalArticulos    = count($articulos);
    $criticos          = collect($articulos)->where('critico', true)->count();
    $stockTotal        = collect($articulos)->sum('stock_total');
    $enCirculacion     = collect($articulos)->sum('pendientes');
    $devueltosTotal    = collect($articulos)->sum('devueltos');
@endphp
<div style="display:grid;grid-template-columns:repeat(5,1fr);gap:.75rem;">
    <div class="ri-card"><span class="ri-card-val" style="color:#1e3a5f">{{ $totalArticulos }}</span><span class="ri-card-lbl">Artículos</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#16a34a">{{ $stockTotal }}</span><span class="ri-card-lbl">Stock Total</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#d97706">{{ $enCirculacion }}</span><span class="ri-card-lbl">En Circulación</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#16a34a">{{ $devueltosTotal }}</span><span class="ri-card-lbl">Devueltos</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:{{ $criticos ? '#dc2626' : '#16a34a' }}">{{ $criticos }}</span><span class="ri-card-lbl">Stock Bajo</span></div>
</div>

<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;overflow:hidden;">
    <div style="padding:.75rem 1.25rem;border-bottom:1px solid #f3f4f6;">
        <h2 style="font-weight:600;color:#1f2937;font-size:.9rem;">Stock consolidado por artículo (todos los talles)</h2>
    </div>
    @if(count($articulos))
    <div style="overflow-x:auto;">
        <table class="ri-table">
            <thead>
                <tr>
                    <th>Artículo</th>
                    <th class="tc">Condición</th>
                    <th class="tc">Categoría</th>
                    <th class="tc">Stock Total</th>
                    <th class="tc">En Circulación</th>
                    <th class="tc">Devueltos</th>
                    <th class="tc">Definitivos</th>
                    <th class="tc">Total Entregas</th>
                    <th class="tc">Stock Mín.</th>
                    <th class="tc">Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach($articulos as $a)
                <tr class="{{ $a['critico'] ? 'r-critico' : '' }}">
                    <td class="font-medium">
                        {{ $a['nombre'] }}
                        <span style="font-size:.72rem;color:#9ca3af;display:block;">{{ count($a['talles']) }} variante(s)</span>
                    </td>
                    <td class="tc">
                        <span class="badge {{ $a['condicion'] === 'Nuevo' ? 'b-verde' : 'b-ambar' }}">
                            {{ $a['condicion'] === 'Nuevo' ? '✨' : '🔄' }} {{ $a['condicion'] }}
                        </span>
                    </td>
                    <td class="tc"><span class="badge b-azul">{{ $a['categoria'] }}</span></td>
                    <td class="tc"><strong style="color:#16a34a">{{ $a['stock_total'] }}</strong></td>
                    <td class="tc">
                        @if($a['pendientes'] > 0)
                            <span class="badge b-ambar">{{ $a['pendientes'] }}</span>
                        @else
                            <span class="text-gray-300">—</span>
                        @endif
                    </td>
                    <td class="tc text-gray-500">{{ $a['devueltos'] }}</td>
                    <td class="tc text-gray-500">{{ $a['definitivos'] }}</td>
                    <td class="tc text-gray-500">{{ $a['entregas_totales'] }}</td>
                    <td class="tc text-gray-400 text-xs">{{ $a['stock_minimo'] }}</td>
                    <td class="tc">
                        @if($a['critico'])
                            <span class="badge b-rojo">⚠ Bajo</span>
                        @else
                            <span class="badge b-verde">✓ OK</span>
                        @endif
                    </td>
                </tr>
                @if(count($a['talles']) > 1)
                <tr>
                    <td colspan="10" style="padding:0;">
                        <div style="background:#f9fafb;padding:6px 12px;font-size:.78rem;">
                            <strong style="color:#6b7280;">Talles:</strong>
                            @foreach($a['talles'] as $t)
                                <span style="display:inline-block;margin:2px 4px;padding:2px 8px;background:#fff;border:1px solid #e5e7eb;border-radius:4px;font-size:.75rem;">
                                    {{ $t['talla'] }} ({{ $t['condicion'] }}): <strong>{{ $t['stock_actual'] }}</strong>
                                </span>
                            @endforeach
                        </div>
                    </td>
                </tr>
                @endif
                @endforeach
            </tbody>
        </table>
    </div>
    @else
        <div class="empty-state"><div class="empty-state-icon">📦</div><div>No hay artículos cargados</div></div>
    @endif
</div>
@endif

{{-- ENTREGAS POR PERÍODO --}}
@if($tab === 'entregas')
@php $entregas = $this->getDatosEntregas(); @endphp

@php
    $totalEntregas  = count($entregas);
    $totalUnidades  = collect($entregas)->sum('cantidad');
    $conDevolucion  = collect($entregas)->where('con_devolucion', 'Sí')->count();
    $sinDevolucion  = collect($entregas)->where('con_devolucion', 'No')->count();
@endphp
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.75rem;">
    <div class="ri-card"><span class="ri-card-val" style="color:#1e3a5f">{{ $totalEntregas }}</span><span class="ri-card-lbl">Entregas</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#16a34a">{{ $totalUnidades }}</span><span class="ri-card-lbl">Unidades entregadas</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#d97706">{{ $conDevolucion }}</span><span class="ri-card-lbl">Con devolución</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#6b7280">{{ $sinDevolucion }}</span><span class="ri-card-lbl">Sin devolución</span></div>
</div>

<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;overflow:hidden;">
    <div style="padding:.75rem 1.25rem;border-bottom:1px solid #f3f4f6;">
        <h2 style="font-weight:600;color:#1f2937;font-size:.9rem;">Detalle de entregas en el período</h2>
    </div>
    @if(count($entregas))
    <div style="overflow-x:auto;">
        <table class="ri-table">
            <thead>
                <tr>
                    <th style="width:70px">Legajo</th>
                    <th>Empleado</th>
                    <th>Artículo</th>
                    <th class="tc">Condición</th>
                    <th class="tc">Talla</th>
                    <th class="tc">Cant.</th>
                    <th class="tc">Fecha</th>
                    <th class="tc">Dev.</th>
                    <th class="tc">Vto. Dev.</th>
                    <th class="tc">Estado</th>
                    <th class="tc">Cargo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($entregas as $e)
                @php
                    $estadoClass = match($e['estado_raw']) {
                        'pendiente_devolucion' => 'b-ambar',
                        'devuelto'             => 'b-verde',
                        default                => 'b-gris',
                    };
                @endphp
                <tr>
                    <td class="text-gray-400 text-xs font-mono">{{ $e['legajo'] }}</td>
                    <td class="font-medium">{{ $e['empleado'] }}</td>
                    <td>{{ $e['articulo'] }}</td>
                    <td class="tc">
                        <span class="badge {{ $e['condicion'] === 'Nuevo' ? 'b-verde' : 'b-ambar' }}">
                            {{ $e['condicion'] === 'Nuevo' ? '✨' : '🔄' }}
                        </span>
                    </td>
                    <td class="tc text-gray-400 text-xs">{{ $e['talla'] }}</td>
                    <td class="tc font-bold">{{ $e['cantidad'] }}</td>
                    <td class="tc text-xs">{{ $e['fecha_entrega'] }}</td>
                    <td class="tc">
                        @if($e['con_devolucion'] === 'Sí')
                            <span class="badge b-ambar">Sí</span>
                        @else
                            <span class="text-gray-300 text-xs">No</span>
                        @endif
                    </td>
                    <td class="tc text-xs text-gray-500">{{ $e['vto_devolucion'] }}</td>
                    <td class="tc"><span class="badge {{ $estadoClass }}">{{ $e['estado'] }}</span></td>
                    <td class="tc">
                        <a href="{{ route('indumentaria.cargo', $e['empleado_id']) }}" target="_blank" title="Imprimir cargo" style="color:#7c3aed;font-size:1rem;">🖨</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
        <div class="empty-state"><div class="empty-state-icon">📋</div><div>Sin entregas en el período seleccionado</div></div>
    @endif
</div>
@endif

{{-- PENDIENTES DE DEVOLUCIÓN --}}
@if($tab === 'pendientes')
@php $pendientes = $this->getDatosPendientes(); @endphp

@php
    $totalPend    = count($pendientes);
    $vencidas     = collect($pendientes)->where('vencida', true)->count();
    $porVencer    = $totalPend - $vencidas;
    $empleadosAfectados = collect($pendientes)->pluck('legajo')->unique()->count();
@endphp
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.75rem;">
    <div class="ri-card"><span class="ri-card-val" style="color:#1e3a5f">{{ $totalPend }}</span><span class="ri-card-lbl">Pendientes</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#dc2626">{{ $vencidas }}</span><span class="ri-card-lbl">Vencidas</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#d97706">{{ $porVencer }}</span><span class="ri-card-lbl">Por vencer</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#6b7280">{{ $empleadosAfectados }}</span><span class="ri-card-lbl">Empleados</span></div>
</div>

<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;overflow:hidden;">
    <div style="padding:.75rem 1.25rem;border-bottom:1px solid #f3f4f6;">
        <h2 style="font-weight:600;color:#1f2937;font-size:.9rem;">Artículos pendientes de devolución</h2>
    </div>
    @if(count($pendientes))
    <div style="overflow-x:auto;">
        <table class="ri-table">
            <thead>
                <tr>
                    <th style="width:70px">Legajo</th>
                    <th>Empleado</th>
                    <th>Sector</th>
                    <th>Artículo</th>
                    <th class="tc">Condición</th>
                    <th class="tc">Talla</th>
                    <th class="tc">Cant.</th>
                    <th class="tc">Fecha Entrega</th>
                    <th class="tc">Vto. Devolución</th>
                    <th class="tc">Días Vencida</th>
                    <th class="tc">Cargo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pendientes as $p)
                <tr class="{{ $p['vencida'] ? 'r-critico' : '' }}">
                    <td class="text-gray-400 text-xs font-mono">{{ $p['legajo'] }}</td>
                    <td class="font-medium">{{ $p['empleado'] }}</td>
                    <td class="text-gray-500 text-xs">{{ $p['sector'] }}</td>
                    <td>{{ $p['articulo'] }}</td>
                    <td class="tc">
                        <span class="badge {{ $p['condicion'] === 'Nuevo' ? 'b-verde' : 'b-ambar' }}">
                            {{ $p['condicion'] === 'Nuevo' ? '✨' : '🔄' }}
                        </span>
                    </td>
                    <td class="tc text-gray-400 text-xs">{{ $p['talla'] }}</td>
                    <td class="tc font-bold">{{ $p['cantidad'] }}</td>
                    <td class="tc text-xs">{{ $p['fecha_entrega'] }}</td>
                    <td class="tc text-xs {{ $p['vencida'] ? 'font-bold' : '' }}" style="{{ $p['vencida'] ? 'color:#dc2626' : '' }}">
                        {{ $p['vto_devolucion'] }}
                    </td>
                    <td class="tc">
                        @if($p['vencida'])
                            <span class="badge b-rojo">{{ $p['dias_vencida'] }} días</span>
                        @else
                            <span class="text-gray-300">—</span>
                        @endif
                    </td>
                    <td class="tc">
                        <a href="{{ route('indumentaria.cargo', $p['empleado_id']) }}" target="_blank" title="Imprimir cargo" style="color:#7c3aed;font-size:1rem;">🖨</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div style="padding:.75rem 1.25rem;border-top:1px solid #f3f4f6;font-size:.75rem;color:#9ca3af;">
        Fila roja = devolución vencida
    </div>
    @else
        <div class="empty-state"><div class="empty-state-icon">✅</div><div>No hay pendientes de devolución</div></div>
    @endif
</div>
@endif

{{-- HISTORIAL POR EMPLEADO --}}
@if($tab === 'historial')
@php $historial = $this->getDatosHistorial(); @endphp

@php
    $totalEnt  = count($historial);
    $activos   = collect($historial)->where('estado_raw', 'pendiente_devolucion')->count();
    $devueltos = collect($historial)->where('estado_raw', 'devuelto')->count();
    $definitivos = collect($historial)->where('estado_raw', 'definitivo')->count();
    $mostrarEmpleado = empty($empleadoId);
@endphp

@if(!$mostrarEmpleado && count($historial) == 0)
    <div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;padding:3rem;text-align:center;color:#9ca3af;">
        <div style="font-size:2rem;margin-bottom:.75rem;">📭</div>
        <div style="font-size:.9rem;font-weight:500;">Sin entregas para este empleado en el período</div>
    </div>
@else
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.75rem;">
    <div class="ri-card"><span class="ri-card-val" style="color:#1e3a5f">{{ $totalEnt }}</span><span class="ri-card-lbl">Total Entregas</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#d97706">{{ $activos }}</span><span class="ri-card-lbl">Pendientes Dev.</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#16a34a">{{ $devueltos }}</span><span class="ri-card-lbl">Devueltos</span></div>
    <div class="ri-card"><span class="ri-card-val" style="color:#6b7280">{{ $definitivos }}</span><span class="ri-card-lbl">Sin devolución</span></div>
</div>

<div style="background:#fff;border-radius:.75rem;border:1px solid #e5e7eb;overflow:hidden;">
    <div style="padding:.75rem 1.25rem;border-bottom:1px solid #f3f4f6;">
        <h2 style="font-weight:600;color:#1f2937;font-size:.9rem;">
            {{ $mostrarEmpleado ? 'Historial de todos los empleados' : 'Historial del empleado' }}
        </h2>
    </div>
    @if(count($historial))
    <div style="overflow-x:auto;">
        <table class="ri-table">
            <thead>
                <tr>
                    @if($mostrarEmpleado)
                    <th>Empleado</th>
                    @endif
                    <th>Artículo</th>
                    <th class="tc">Condición</th>
                    <th class="tc">Talla</th>
                    <th class="tc">Cant.</th>
                    <th class="tc">Fecha Entrega</th>
                    <th class="tc">Dev.</th>
                    <th class="tc">Estado</th>
                    <th>Devoluciones</th>
                    <th>Entregó</th>
                </tr>
            </thead>
            <tbody>
                @foreach($historial as $h)
                @php
                    $estadoClass = match($h['estado_raw']) {
                        'pendiente_devolucion' => 'b-ambar',
                        'devuelto'             => 'b-verde',
                        default                => 'b-gris',
                    };
                @endphp
                <tr>
                    @if($mostrarEmpleado)
                    <td class="font-medium">{{ $h['empleado'] }}</td>
                    @endif
                    <td class="font-medium">{{ $h['articulo'] }}</td>
                    <td class="tc">
                        <span class="badge {{ $h['condicion'] === 'Nuevo' ? 'b-verde' : 'b-ambar' }}">
                            {{ $h['condicion'] === 'Nuevo' ? '✨' : '🔄' }}
                        </span>
                    </td>
                    <td class="tc text-gray-400 text-xs">{{ $h['talla'] }}</td>
                    <td class="tc font-bold">{{ $h['cantidad'] }}</td>
                    <td class="tc text-xs">{{ $h['fecha_entrega'] }}</td>
                    <td class="tc">
                        @if($h['con_devolucion'] === 'Sí')
                            <span class="badge b-ambar">Sí</span>
                        @else
                            <span class="text-gray-300 text-xs">No</span>
                        @endif
                    </td>
                    <td class="tc"><span class="badge {{ $estadoClass }}">{{ $h['estado'] }}</span></td>
                    <td>
                        @forelse($h['devoluciones'] as $dev)
                            <div style="font-size:.78rem;color:#374151;padding:2px 0;">
                                ↩ <strong>{{ $dev['fecha'] }}</strong> · {{ $dev['cantidad'] }} u. · {{ $dev['recibido'] }}
                                @if($dev['obs']) <span style="color:#9ca3af"> — {{ $dev['obs'] }}</span> @endif
                            </div>
                        @empty
                            <span class="text-gray-300">—</span>
                        @endforelse
                    </td>
                    <td class="text-gray-500 text-xs">{{ $h['entregado_por'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
        <div class="empty-state"><div class="empty-state-icon">📭</div><div>Sin entregas para este empleado en el período</div></div>
    @endif
</div>
@endif
@endif

</div>
</x-filament-panels::page>
