<x-filament-panels::page>

@php
    $empleados = $this->getEmpleados();
@endphp

<div class="page-container">

{{-- TABS --}}
<div class="tabs-bar">
    <div class="tab-bar">
        <button wire:click="$set('tab','stock')"      class="tab-btn {{ $tab === 'stock'      ? 'active' : '' }}">📦 Stock Actual</button>
        <button wire:click="$set('tab','articulos')"  class="tab-btn {{ $tab === 'articulos'  ? 'active' : '' }}">📊 Por Artículo</button>
        <button wire:click="$set('tab','entregas')"   class="tab-btn {{ $tab === 'entregas'   ? 'active' : '' }}">📋 Entregas</button>
        <button wire:click="$set('tab','pendientes')" class="tab-btn {{ $tab === 'pendientes' ? 'active' : '' }}">⏳ Pendientes de Devolución</button>
        <button wire:click="$set('tab','historial')"  class="tab-btn {{ $tab === 'historial'  ? 'active' : '' }}">👤 Historial por Empleado</button>
    </div>
</div>

{{-- FILTROS --}}
<div class="filter-bar">

    @if(in_array($tab, ['entregas', 'historial']))
    <div style="display:flex;align-items:center;gap:.5rem;">
        <label class="filter-label">Desde:</label>
        <input type="date" wire:model.live="fechaDesde" class="filter-input">
        @if($fechaDesde)
        <span class="badge badge-info" style="text-transform:capitalize;">
            {{ \Carbon\Carbon::parse($fechaDesde)->locale('es')->isoFormat('ddd') }}
        </span>
        @endif
    </div>
    <div style="display:flex;align-items:center;gap:.5rem;">
        <label class="filter-label">Hasta:</label>
        <input type="date" wire:model.live="fechaHasta" class="filter-input">
        @if($fechaHasta)
        <span class="badge badge-info" style="text-transform:capitalize;">
            {{ \Carbon\Carbon::parse($fechaHasta)->locale('es')->isoFormat('ddd') }}
        </span>
        @endif
    </div>
    @endif

    @if(in_array($tab, ['entregas', 'pendientes', 'historial']))
    <div style="display:flex;align-items:center;gap:.5rem;">
        <label class="filter-label">Empleado:</label>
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
            <button wire:click="exportarStockExcel" class="btn btn-success">⬇ Excel Stock</button>
        @elseif($tab === 'articulos')
            <button wire:click="exportarPorArticuloExcel" class="btn btn-success">⬇ Excel Artículos</button>
        @elseif($tab === 'entregas')
            <button wire:click="exportarEntregasExcel" class="btn btn-success">⬇ Excel Entregas</button>
        @elseif($tab === 'pendientes')
            <button wire:click="exportarPendientesExcel" class="btn btn-success">⬇ Excel Pendientes</button>
        @elseif($tab === 'historial')
            <button wire:click="exportarHistorialExcel" class="btn btn-success">⬇ Excel Historial</button>
        @endif

        @if($tab === 'historial' && $empleadoId)
            <a href="{{ route('indumentaria.cargo', $empleadoId) }}" target="_blank"
               class="btn" style="background:#7c3aed;color:#fff;">🖨 Imprimir Cargo</a>
        @endif
    </div>
</div>

{{-- ────────────────────── STOCK ────────────────────── --}}
@if($tab === 'stock')
@php
    $stock           = $this->getDatosStock();
    $totalArticulos  = count($stock);
    $criticos        = collect($stock)->where('critico', true)->count();
    $totalStock      = collect($stock)->sum('stock_actual');
    $totalPendientes = collect($stock)->sum('pendientes');
@endphp

<div class="stats-grid-4">
    <div class="stat-card"><span class="stat-value" style="color:var(--color-primary)">{{ $totalArticulos }}</span><span class="stat-label">Artículos</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--color-success)">{{ $totalStock }}</span><span class="stat-label">Unidades en Stock</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--color-warning)">{{ $totalPendientes }}</span><span class="stat-label">Pendientes Dev.</span></div>
    <div class="stat-card"><span class="stat-value" style="color:{{ $criticos ? 'var(--color-danger)' : 'var(--color-success)' }}">{{ $criticos }}</span><span class="stat-label">Stock Bajo</span></div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">Estado del stock por artículo</span>
    </div>
    @if(count($stock))
    <div class="table-wrap">
        <table class="data-table" style="min-width:720px;">
            <thead>
                <tr>
                    <th>Artículo</th>
                    <th>Categoría</th>
                    <th class="center">Condición</th>
                    <th class="center">Talla</th>
                    <th class="center">Stock Actual</th>
                    <th class="center">Stock Mínimo</th>
                    <th class="center">Total Entregas</th>
                    <th class="center">Pend. Dev.</th>
                    <th class="center">Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stock as $s)
                <tr class="{{ $s['critico'] ? 'row-critico' : '' }}">
                    <td style="font-weight:500">{{ $s['nombre'] }}</td>
                    <td><span class="badge badge-info">{{ $s['categoria'] }}</span></td>
                    <td class="center">
                        <span class="badge {{ $s['condicion'] === 'Nuevo' ? 'badge-success' : 'badge-amber' }}">
                            {{ $s['condicion'] === 'Nuevo' ? '✨' : '🔄' }} {{ $s['condicion'] }}
                        </span>
                    </td>
                    <td class="center" style="font-size:.8rem;color:var(--text-muted)">{{ $s['talla'] }}</td>
                    <td class="center"><strong style="color:{{ $s['critico'] ? 'var(--color-danger)' : 'var(--color-success)' }}">{{ $s['stock_actual'] }}</strong></td>
                    <td class="center" style="font-size:.8rem;color:var(--text-placeholder)">{{ $s['stock_minimo'] }}</td>
                    <td class="center" style="color:var(--text-muted)">{{ $s['entregas_totales'] }}</td>
                    <td class="center">
                        @if($s['pendientes'] > 0)
                            <span class="badge badge-amber">{{ $s['pendientes'] }}</span>
                        @else
                            <span style="color:var(--border-color)">—</span>
                        @endif
                    </td>
                    <td class="center">
                        @if($s['critico'])
                            <span class="badge badge-danger">⚠ Stock bajo</span>
                        @else
                            <span class="badge badge-success">✓ OK</span>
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

{{-- ────────────────────── POR ARTÍCULO ────────────────────── --}}
@if($tab === 'articulos')
@php
    $articulos      = $this->getDatosPorArticulo();
    $totalArticulos = count($articulos);
    $criticos       = collect($articulos)->where('critico', true)->count();
    $stockTotal     = collect($articulos)->sum('stock_total');
    $enCirculacion  = collect($articulos)->sum('pendientes');
    $devueltosTotal = collect($articulos)->sum('devueltos');
@endphp

<div class="stats-grid-5">
    <div class="stat-card"><span class="stat-value" style="color:var(--color-primary)">{{ $totalArticulos }}</span><span class="stat-label">Artículos</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--color-success)">{{ $stockTotal }}</span><span class="stat-label">Stock Total</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--color-warning)">{{ $enCirculacion }}</span><span class="stat-label">En Circulación</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--color-success)">{{ $devueltosTotal }}</span><span class="stat-label">Devueltos</span></div>
    <div class="stat-card"><span class="stat-value" style="color:{{ $criticos ? 'var(--color-danger)' : 'var(--color-success)' }}">{{ $criticos }}</span><span class="stat-label">Stock Bajo</span></div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">Stock consolidado por artículo (todos los talles)</span>
    </div>
    @if(count($articulos))
    <div class="table-wrap">
        <table class="data-table" style="min-width:760px;">
            <thead>
                <tr>
                    <th>Artículo</th>
                    <th class="center">Condición</th>
                    <th class="center">Categoría</th>
                    <th class="center">Stock Total</th>
                    <th class="center">En Circulación</th>
                    <th class="center">Devueltos</th>
                    <th class="center">Definitivos</th>
                    <th class="center">Total Entregas</th>
                    <th class="center">Stock Mín.</th>
                    <th class="center">Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach($articulos as $a)
                <tr class="{{ $a['critico'] ? 'row-critico' : '' }}">
                    <td style="font-weight:500">
                        {{ $a['nombre'] }}
                        <span style="font-size:.72rem;color:var(--text-placeholder);display:block;">{{ count($a['talles']) }} variante(s)</span>
                    </td>
                    <td class="center">
                        <span class="badge {{ $a['condicion'] === 'Nuevo' ? 'badge-success' : 'badge-amber' }}">
                            {{ $a['condicion'] === 'Nuevo' ? '✨' : '🔄' }} {{ $a['condicion'] }}
                        </span>
                    </td>
                    <td class="center"><span class="badge badge-info">{{ $a['categoria'] }}</span></td>
                    <td class="center"><strong style="color:var(--color-success)">{{ $a['stock_total'] }}</strong></td>
                    <td class="center">
                        @if($a['pendientes'] > 0)
                            <span class="badge badge-amber">{{ $a['pendientes'] }}</span>
                        @else
                            <span style="color:var(--border-color)">—</span>
                        @endif
                    </td>
                    <td class="center" style="color:var(--text-muted)">{{ $a['devueltos'] }}</td>
                    <td class="center" style="color:var(--text-muted)">{{ $a['definitivos'] }}</td>
                    <td class="center" style="color:var(--text-muted)">{{ $a['entregas_totales'] }}</td>
                    <td class="center" style="font-size:.8rem;color:var(--text-placeholder)">{{ $a['stock_minimo'] }}</td>
                    <td class="center">
                        @if($a['critico'])
                            <span class="badge badge-danger">⚠ Bajo</span>
                        @else
                            <span class="badge badge-success">✓ OK</span>
                        @endif
                    </td>
                </tr>
                @if(count($a['talles']) > 1)
                <tr>
                    <td colspan="10" style="padding:0;">
                        <div style="background:var(--bg-hover);padding:6px 12px;font-size:.78rem;">
                            <strong style="color:var(--text-muted);">Talles:</strong>
                            @foreach($a['talles'] as $t)
                                <span style="display:inline-block;margin:2px 4px;padding:2px 8px;background:var(--bg-card);border:1px solid var(--border-color);border-radius:4px;font-size:.75rem;color:var(--text-secondary)">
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

{{-- ────────────────────── ENTREGAS ────────────────────── --}}
@if($tab === 'entregas')
@php
    $entregas      = $this->getDatosEntregas();
    $totalEntregas = count($entregas);
    $totalUnidades = collect($entregas)->sum('cantidad');
    $conDevolucion = collect($entregas)->where('con_devolucion', 'Sí')->count();
    $sinDevolucion = collect($entregas)->where('con_devolucion', 'No')->count();
@endphp

<div class="stats-grid-4">
    <div class="stat-card"><span class="stat-value" style="color:var(--color-primary)">{{ $totalEntregas }}</span><span class="stat-label">Entregas</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--color-success)">{{ $totalUnidades }}</span><span class="stat-label">Unidades entregadas</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--color-warning)">{{ $conDevolucion }}</span><span class="stat-label">Con devolución</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--text-muted)">{{ $sinDevolucion }}</span><span class="stat-label">Sin devolución</span></div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">Detalle de entregas en el período</span>
    </div>
    @if(count($entregas))
    <div class="table-wrap">
        <table class="data-table" style="min-width:760px;">
            <thead>
                <tr>
                    <th style="width:70px">Legajo</th>
                    <th>Empleado</th>
                    <th>Artículo</th>
                    <th class="center">Condición</th>
                    <th class="center">Talla</th>
                    <th class="center">Cant.</th>
                    <th class="center">Fecha</th>
                    <th class="center">Dev.</th>
                    <th class="center">Vto. Dev.</th>
                    <th class="center">Estado</th>
                    <th class="center">Cargo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($entregas as $e)
                @php
                    $estadoClass = match($e['estado_raw']) {
                        'pendiente_devolucion' => 'badge-amber',
                        'devuelto'             => 'badge-success',
                        default                => 'badge-gray',
                    };
                @endphp
                <tr>
                    <td class="font-mono text-xs" style="color:var(--text-placeholder)">{{ $e['legajo'] }}</td>
                    <td style="font-weight:500">{{ $e['empleado'] }}</td>
                    <td>{{ $e['articulo'] }}</td>
                    <td class="center">
                        <span class="badge {{ $e['condicion'] === 'Nuevo' ? 'badge-success' : 'badge-amber' }}">
                            {{ $e['condicion'] === 'Nuevo' ? '✨' : '🔄' }}
                        </span>
                    </td>
                    <td class="center" style="font-size:.8rem;color:var(--text-placeholder)">{{ $e['talla'] }}</td>
                    <td class="center" style="font-weight:700">{{ $e['cantidad'] }}</td>
                    <td class="center" style="font-size:.8rem">{{ $e['fecha_entrega'] }}</td>
                    <td class="center">
                        @if($e['con_devolucion'] === 'Sí')
                            <span class="badge badge-amber">Sí</span>
                        @else
                            <span style="font-size:.8rem;color:var(--text-placeholder)">No</span>
                        @endif
                    </td>
                    <td class="center" style="font-size:.8rem;color:var(--text-muted)">{{ $e['vto_devolucion'] }}</td>
                    <td class="center"><span class="badge {{ $estadoClass }}">{{ $e['estado'] }}</span></td>
                    <td class="center">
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

{{-- ────────────────────── PENDIENTES ────────────────────── --}}
@if($tab === 'pendientes')
@php
    $pendientes         = $this->getDatosPendientes();
    $totalPend          = count($pendientes);
    $vencidas           = collect($pendientes)->where('vencida', true)->count();
    $porVencer          = $totalPend - $vencidas;
    $empleadosAfectados = collect($pendientes)->pluck('legajo')->unique()->count();
@endphp

<div class="stats-grid-4">
    <div class="stat-card"><span class="stat-value" style="color:var(--color-primary)">{{ $totalPend }}</span><span class="stat-label">Pendientes</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--color-danger)">{{ $vencidas }}</span><span class="stat-label">Vencidas</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--color-warning)">{{ $porVencer }}</span><span class="stat-label">Por vencer</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--text-muted)">{{ $empleadosAfectados }}</span><span class="stat-label">Empleados</span></div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">Artículos pendientes de devolución</span>
    </div>
    @if(count($pendientes))
    <div class="table-wrap">
        <table class="data-table" style="min-width:800px;">
            <thead>
                <tr>
                    <th style="width:70px">Legajo</th>
                    <th>Empleado</th>
                    <th>Sector</th>
                    <th>Artículo</th>
                    <th class="center">Condición</th>
                    <th class="center">Talla</th>
                    <th class="center">Cant.</th>
                    <th class="center">Fecha Entrega</th>
                    <th class="center">Vto. Devolución</th>
                    <th class="center">Días Vencida</th>
                    <th class="center">Cargo</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pendientes as $p)
                <tr class="{{ $p['vencida'] ? 'row-critico' : '' }}">
                    <td class="font-mono text-xs" style="color:var(--text-placeholder)">{{ $p['legajo'] }}</td>
                    <td style="font-weight:500">{{ $p['empleado'] }}</td>
                    <td style="font-size:.8rem;color:var(--text-muted)">{{ $p['sector'] }}</td>
                    <td>{{ $p['articulo'] }}</td>
                    <td class="center">
                        <span class="badge {{ $p['condicion'] === 'Nuevo' ? 'badge-success' : 'badge-amber' }}">
                            {{ $p['condicion'] === 'Nuevo' ? '✨' : '🔄' }}
                        </span>
                    </td>
                    <td class="center" style="font-size:.8rem;color:var(--text-placeholder)">{{ $p['talla'] }}</td>
                    <td class="center" style="font-weight:700">{{ $p['cantidad'] }}</td>
                    <td class="center" style="font-size:.8rem">{{ $p['fecha_entrega'] }}</td>
                    <td class="center" style="font-size:.8rem;{{ $p['vencida'] ? 'color:var(--color-danger);font-weight:700' : '' }}">
                        {{ $p['vto_devolucion'] }}
                    </td>
                    <td class="center">
                        @if($p['vencida'])
                            <span class="badge badge-danger">{{ $p['dias_vencida'] }} días</span>
                        @else
                            <span style="color:var(--border-color)">—</span>
                        @endif
                    </td>
                    <td class="center">
                        <a href="{{ route('indumentaria.cargo', $p['empleado_id']) }}" target="_blank" title="Imprimir cargo" style="color:#7c3aed;font-size:1rem;">🖨</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-header" style="font-size:.75rem;color:var(--text-placeholder);">
        Fila roja = devolución vencida
    </div>
    @else
        <div class="empty-state"><div class="empty-state-icon">✅</div><div>No hay pendientes de devolución</div></div>
    @endif
</div>
@endif

{{-- ────────────────────── HISTORIAL ────────────────────── --}}
@if($tab === 'historial')
@php
    $historial       = $this->getDatosHistorial();
    $totalEnt        = count($historial);
    $activos         = collect($historial)->where('estado_raw', 'pendiente_devolucion')->count();
    $devueltos       = collect($historial)->where('estado_raw', 'devuelto')->count();
    $definitivos     = collect($historial)->where('estado_raw', 'definitivo')->count();
    $mostrarEmpleado = empty($empleadoId);
@endphp

@if(!$mostrarEmpleado && count($historial) == 0)
    <div class="card">
        <div class="empty-state">
            <div class="empty-state-icon">📭</div>
            <div>Sin entregas para este empleado en el período</div>
        </div>
    </div>
@else
<div class="stats-grid-4">
    <div class="stat-card"><span class="stat-value" style="color:var(--color-primary)">{{ $totalEnt }}</span><span class="stat-label">Total Entregas</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--color-warning)">{{ $activos }}</span><span class="stat-label">Pendientes Dev.</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--color-success)">{{ $devueltos }}</span><span class="stat-label">Devueltos</span></div>
    <div class="stat-card"><span class="stat-value" style="color:var(--text-muted)">{{ $definitivos }}</span><span class="stat-label">Sin devolución</span></div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title">
            {{ $mostrarEmpleado ? 'Historial de todos los empleados' : 'Historial del empleado' }}
        </span>
    </div>
    @if(count($historial))
    <div class="table-wrap">
        <table class="data-table" style="min-width:640px;">
            <thead>
                <tr>
                    @if($mostrarEmpleado)
                    <th>Empleado</th>
                    @endif
                    <th>Artículo</th>
                    <th class="center">Condición</th>
                    <th class="center">Talla</th>
                    <th class="center">Cant.</th>
                    <th class="center">Fecha Entrega</th>
                    <th class="center">Dev.</th>
                    <th class="center">Estado</th>
                    <th>Devoluciones</th>
                    <th>Entregó</th>
                </tr>
            </thead>
            <tbody>
                @foreach($historial as $h)
                @php
                    $estadoClass = match($h['estado_raw']) {
                        'pendiente_devolucion' => 'badge-amber',
                        'devuelto'             => 'badge-success',
                        default                => 'badge-gray',
                    };
                @endphp
                <tr>
                    @if($mostrarEmpleado)
                    <td style="font-weight:500">{{ $h['empleado'] }}</td>
                    @endif
                    <td style="font-weight:500">{{ $h['articulo'] }}</td>
                    <td class="center">
                        <span class="badge {{ $h['condicion'] === 'Nuevo' ? 'badge-success' : 'badge-amber' }}">
                            {{ $h['condicion'] === 'Nuevo' ? '✨' : '🔄' }}
                        </span>
                    </td>
                    <td class="center" style="font-size:.8rem;color:var(--text-placeholder)">{{ $h['talla'] }}</td>
                    <td class="center" style="font-weight:700">{{ $h['cantidad'] }}</td>
                    <td class="center" style="font-size:.8rem">{{ $h['fecha_entrega'] }}</td>
                    <td class="center">
                        @if($h['con_devolucion'] === 'Sí')
                            <span class="badge badge-amber">Sí</span>
                        @else
                            <span style="font-size:.8rem;color:var(--text-placeholder)">No</span>
                        @endif
                    </td>
                    <td class="center"><span class="badge {{ $estadoClass }}">{{ $h['estado'] }}</span></td>
                    <td>
                        @forelse($h['devoluciones'] as $dev)
                            <div style="font-size:.78rem;color:var(--text-secondary);padding:2px 0;">
                                ↩ <strong>{{ $dev['fecha'] }}</strong> · {{ $dev['cantidad'] }} u. · {{ $dev['recibido'] }}
                                @if($dev['obs']) <span style="color:var(--text-placeholder)"> — {{ $dev['obs'] }}</span> @endif
                            </div>
                        @empty
                            <span style="color:var(--border-color)">—</span>
                        @endforelse
                    </td>
                    <td style="font-size:.8rem;color:var(--text-muted)">{{ $h['entregado_por'] }}</td>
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
