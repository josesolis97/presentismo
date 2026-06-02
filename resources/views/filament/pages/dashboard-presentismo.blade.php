<x-filament-panels::page>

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
        'franco'     => '🔵 Franco',
        'sin_turno'  => '— Sin turno',
    ];
    $tabs = [
        'todos'      => 'Todos ('  . count($datos) . ')',
        'presente'   => 'Presentes ('  . $stats['presentes'] . ')',
        'vacaciones' => 'Vacaciones (' . $stats['vacaciones'] . ')',
        'licencia'   => 'Licencias ('  . $stats['licencias'] . ')',
        'ausente'    => 'Ausentes ('   . $stats['ausentes'] . ')',
        'sin_fichar' => 'Sin fichar (' . $stats['sinFichar'] . ')',
        'franco'     => 'Franco ('     . $stats['francos'] . ')',
        'sin_turno'  => 'Sin turno ('  . $stats['sinTurno'] . ')',
    ];
@endphp

<div class="page-container">

    {{-- ═══ BARRA DE FILTROS ══════════════════════════════════════ --}}
    <div class="filter-bar">

        <div style="display:flex;align-items:center;gap:.5rem;">
            <label class="filter-label">📅 Fecha:</label>
            <input type="date" wire:model.live="fecha" class="filter-input">
            <span class="badge badge-info" style="text-transform:capitalize;">
                {{ Carbon\Carbon::parse($this->fecha)->locale('es')->isoFormat('ddd') }}
            </span>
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

        <div style="margin-left:auto;font-size:.85rem;font-weight:600;color:var(--text-muted);">
            {{ Carbon\Carbon::parse($this->fecha)->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY') }}
        </div>
    </div>

    {{-- ═══ CARDS DE ESTADÍSTICAS ════════════════════════════════ --}}
    <div class="stats-grid-7">

        <div class="stat-card">
            <span class="stat-value" style="color:var(--color-success)">{{ $stats['presentes'] }}</span>
            <span class="stat-label">Presentes</span>
            <span class="stat-sub">de {{ $stats['totalActivos'] }}</span>
        </div>

        <div class="stat-card">
            <span class="stat-value" style="color:#0d9488">{{ $stats['vacaciones'] }}</span>
            <span class="stat-label">Vacaciones</span>
        </div>

        <div class="stat-card">
            <span class="stat-value" style="color:var(--color-info)">{{ $stats['licencias'] }}</span>
            <span class="stat-label">Licencias</span>
        </div>

        <div class="stat-card">
            <span class="stat-value" style="color:var(--color-danger)">{{ $stats['ausentes'] }}</span>
            <span class="stat-label">Ausentes</span>
        </div>

        <div class="stat-card">
            <span class="stat-value" style="color:var(--text-muted)">{{ $stats['sinFichar'] }}</span>
            <span class="stat-label">Sin fichar</span>
        </div>

        <div class="stat-card">
            <span class="stat-value" style="color:var(--color-warning)">{{ $stats['conTardanza'] }}</span>
            <span class="stat-label">Con tardanza</span>
        </div>

        <div class="stat-card">
            <span class="stat-value"
                style="color:{{ $stats['porcentaje'] >= 90 ? 'var(--color-success)' : ($stats['porcentaje'] >= 75 ? 'var(--color-warning)' : 'var(--color-danger)') }}">
                {{ $stats['porcentaje'] }}%
            </span>
            <span class="stat-label">% Presentismo</span>
        </div>

    </div>

    {{-- ═══ TABLA ══════════════════════════════════════════════════ --}}
    <div class="card">

        <div class="card-header">
            <div class="tab-bar">
                @foreach($tabs as $key => $label)
                <button wire:click="$set('filtro', '{{ $key }}')"
                    class="tab-btn tab-{{ $key }} {{ $this->filtro === $key ? 'active' : '' }}">
                    {{ $label }}
                </button>
                @endforeach
            </div>
        </div>

        @if(count($datos))
        <div class="table-wrap">
            <table class="data-table" style="min-width:520px;">
                <thead>
                    <tr>
                        <th style="width:80px">Legajo</th>
                        <th>Apellido y Nombre</th>
                        <th>Sector</th>
                        <th>Objetivo</th>
                        <th>Turno</th>
                        <th class="center" style="width:110px">Horario prog.</th>
                        <th class="center" style="width:160px">Estado / Tipo</th>
                        <th class="center" style="width:100px">Tardanza</th>
                    </tr>
                </thead>
                <tbody>
                    @php $grupoActual = null; @endphp

                    @foreach($datos as $fila)
                    @php
                        if ($this->filtro === 'todos' && $fila['tipo'] !== $grupoActual) {
                            $grupoActual = $fila['tipo'];
                            $mostrarSep  = true;
                        } else {
                            $mostrarSep = false;
                        }

                        $rowClass = 'row-' . $fila['tipo'];
                        if ($fila['tipo'] === 'presente' && $fila['tardanza'] > 0) {
                            $rowClass = 'row-tardanza';
                        }
                    @endphp

                    @if($mostrarSep)
                    <tr class="separator-row">
                        <td colspan="8">{{ $grupoLabels[$fila['tipo']] ?? $fila['tipo'] }}</td>
                    </tr>
                    @endif

                    <tr class="{{ $rowClass }}">
                        <td class="font-mono text-xs" style="color:var(--text-placeholder)">{{ $fila['legajo'] }}</td>

                        <td style="font-weight:500;color:var(--text-primary)">
                            {{ strtoupper($fila['apellido']) }}, {{ $fila['nombre'] }}
                        </td>

                        <td style="font-size:.8rem;color:var(--text-muted)">{{ $fila['sector'] }}</td>

                        <td style="font-size:.8rem;color:var(--text-muted)">{{ $fila['objetivo'] }}</td>

                        <td style="font-size:.8rem;color:var(--text-muted)">{{ $fila['turno'] }}</td>

                        <td class="center" style="font-size:.78rem;font-family:monospace;color:var(--text-muted)">
                            @if($fila['hora_entrada'])
                                {{ $fila['hora_entrada'] }} – {{ $fila['hora_salida'] }}
                            @else
                                <span style="color:var(--border-color)">—</span>
                            @endif
                        </td>

                        <td class="center">
                            @if($fila['tipo'] === 'presente')
                                <span class="badge badge-success">✓ {{ $fila['subtipo'] }}</span>
                            @elseif($fila['tipo'] === 'vacaciones')
                                <span class="badge badge-teal">🌴 {{ $fila['subtipo'] }}</span>
                            @elseif($fila['tipo'] === 'licencia')
                                <span class="badge badge-info">📋 {{ $fila['subtipo'] }}</span>
                            @elseif($fila['tipo'] === 'ausente')
                                <span class="badge badge-danger">✕ {{ $fila['subtipo'] }}</span>
                            @elseif($fila['tipo'] === 'franco')
                                <span class="badge badge-purple">🔵 {{ $fila['subtipo'] }}</span>
                            @elseif($fila['tipo'] === 'sin_turno')
                                <span class="badge badge-purple">— {{ $fila['subtipo'] }}</span>
                            @else
                                <span class="badge badge-gray">? {{ $fila['subtipo'] }}</span>
                            @endif
                        </td>

                        <td class="center">
                            @if($fila['tardanza'] > 0)
                                <span class="badge badge-amber">
                                    {{ $fila['tardanza'] }} min
                                    @if($fila['justificado'])
                                        <span style="color:var(--color-success)" title="Justificado">✓</span>
                                    @endif
                                </span>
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
            <span class="badge badge-success">✓ Presente</span>
            <span class="badge badge-teal">🌴 Vacaciones</span>
            <span class="badge badge-info">📋 Licencia</span>
            <span class="badge badge-danger">✕ Ausente</span>
            <span class="badge badge-gray">? Sin fichar</span>
            <span class="badge badge-purple">🔵 Franco</span>
            <span class="badge badge-purple">— Sin turno</span>
            <span class="badge badge-amber">Tardanza</span>
            <span style="margin-left:auto;">Filas ordenadas por estado → apellido</span>
        </div>

        @else
            <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <div style="font-size:.9rem;font-weight:500;">Sin registros para este día</div>
                <div style="font-size:.8rem;margin-top:.25rem;color:var(--text-placeholder)">
                    {{ Carbon\Carbon::parse($this->fecha)->locale('es')->isoFormat('dddd D [de] MMMM') }}
                    @if($this->filtro !== 'todos') — filtro: {{ $this->filtro }} @endif
                </div>
            </div>
        @endif
    </div>

</div>
</x-filament-panels::page>
