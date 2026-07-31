<x-filament-panels::page>

<div class="page-container">

    @if($fase === 'seleccion')
    {{-- ═══ FASE 1: SELECCIÓN DE RANGO ═══════════════════════════════ --}}
    <div class="card" style="max-width:520px;">
        <div class="card-header">
            <span class="card-title">Aplicar programaciones pasadas</span>
        </div>
        <div style="padding:1.25rem;display:flex;flex-direction:column;gap:1rem;">

            <div style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap;">
                <div style="flex:1;min-width:160px;">
                    <label class="filter-label" style="display:block;margin-bottom:.35rem;">Desde</label>
                    <input type="date" wire:model="fechaDesde"
                           style="width:100%;padding:.45rem .65rem;border:1px solid var(--border-color,#e5e7eb);border-radius:.375rem;font-size:.875rem;background:var(--bg-input,#fff);color:var(--text-primary,#111);">
                </div>
                <div style="flex:1;min-width:160px;">
                    <label class="filter-label" style="display:block;margin-bottom:.35rem;">Hasta</label>
                    <input type="date" wire:model="fechaHasta"
                           style="width:100%;padding:.45rem .65rem;border:1px solid var(--border-color,#e5e7eb);border-radius:.375rem;font-size:.875rem;background:var(--bg-input,#fff);color:var(--text-primary,#111);">
                </div>
            </div>

            <p style="font-size:.8rem;color:var(--text-muted,#6b7280);">
                Solo se procesan turnos con horario definido (no FRANCO). Las programaciones que ya tienen fichada se marcan como aplicadas sin crear una nueva.
            </p>

            <div>
                <button wire:click="verPreview" wire:loading.attr="disabled"
                        class="btn btn-primary" style="min-width:160px;">
                    <span wire:loading.remove wire:target="verPreview">Ver preview →</span>
                    <span wire:loading wire:target="verPreview">Calculando…</span>
                </button>
            </div>
        </div>
    </div>

    @else
    {{-- ═══ FASE 2: PREVIEW ═══════════════════════════════════════════ --}}
    @php
        $nuevas    = $this->totalNuevas();
        $huerfanas = $this->totalHuerfanas();
        $yaTiene   = $this->totalYaTiene();
        $ausencia  = $this->totalAusencia();
        $total     = count($preview);
    @endphp

    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;margin-bottom:1rem;">
        <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
            <span style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;padding:.3rem .75rem;border-radius:.375rem;font-size:.82rem;font-weight:600;">
                ✓ {{ $nuevas }} fichadas a crear
            </span>
            @if($huerfanas > 0)
            <span style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;padding:.3rem .75rem;border-radius:.375rem;font-size:.82rem;font-weight:600;">
                ↺ {{ $huerfanas }} aplicadas sin fichada
            </span>
            @endif
            @if($yaTiene > 0)
            <span style="background:#f9fafb;color:#374151;border:1px solid #e5e7eb;padding:.3rem .75rem;border-radius:.375rem;font-size:.82rem;">
                ↩ {{ $yaTiene }} ya tienen fichada
            </span>
            @endif
            @if($ausencia > 0)
            <span style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;padding:.3rem .75rem;border-radius:.375rem;font-size:.82rem;">
                ⊘ {{ $ausencia }} con ausencia
            </span>
            @endif
        </div>
        <div style="display:flex;gap:.5rem;">
            <button wire:click="volver" class="btn btn-sm btn-secondary">← Volver</button>
            @if($nuevas > 0 || $yaTiene > 0 || $huerfanas > 0)
            <button wire:click="ejecutar"
                    wire:confirm="¿Confirmar? Se crearán {{ $nuevas + $huerfanas }} fichadas y se marcarán {{ $yaTiene }} programaciones como aplicadas."
                    wire:loading.attr="disabled"
                    class="btn btn-sm btn-primary">
                <span wire:loading.remove wire:target="ejecutar">⚡ Ejecutar ({{ $nuevas + $huerfanas + $yaTiene }})</span>
                <span wire:loading wire:target="ejecutar">Aplicando…</span>
            </button>
            @endif
        </div>
    </div>

    @if($total === 0)
    <div class="card" style="padding:2rem;text-align:center;color:var(--text-muted,#6b7280);">
        No hay programaciones pendientes en el período seleccionado.
    </div>
    @else
    <div class="card">
        <div class="table-wrap">
            <table class="data-table" style="min-width:820px;">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Empleado</th>
                        <th>Sector</th>
                        <th>Turno</th>
                        <th class="center">Horario</th>
                        <th class="center">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($preview as $row)
                    @php
                        $bgRow = match($row['accion']) {
                            'nueva'     => '',
                            'huerfana'  => 'background:#eff6ff;',
                            'ya_tiene'  => 'background:#f9fafb;',
                            'ausencia'  => 'background:#fff7ed;',
                            default     => '',
                        };
                    @endphp
                    <tr style="{{ $bgRow }}">
                        <td style="white-space:nowrap;font-size:.82rem;">
                            <span style="font-weight:500;">{{ \Carbon\Carbon::parse($row['fecha'])->format('d/m/Y') }}</span>
                            <span style="color:var(--text-muted,#9ca3af);margin-left:.3rem;">{{ $row['dia'] }}</span>
                        </td>
                        <td>
                            <span style="font-size:.78rem;color:var(--text-muted,#9ca3af);margin-right:.35rem;">{{ $row['legajo'] }}</span>
                            <span style="font-weight:500;font-size:.88rem;">{{ $row['nombre'] }}</span>
                        </td>
                        <td style="font-size:.82rem;color:var(--text-muted,#6b7280);">{{ $row['sector'] }}</td>
                        <td style="font-size:.85rem;">{{ $row['turno'] }}</td>
                        <td class="center" style="font-size:.82rem;font-family:monospace;">
                            {{ $row['hora_entrada'] }} – {{ $row['hora_salida'] }}
                        </td>
                        <td class="center">
                            @if($row['accion'] === 'nueva')
                                <span style="background:#dcfce7;color:#15803d;padding:.15rem .55rem;border-radius:.25rem;font-size:.75rem;font-weight:600;">Nueva fichada</span>
                            @elseif($row['accion'] === 'huerfana')
                                <span style="background:#dbeafe;color:#1e40af;padding:.15rem .55rem;border-radius:.25rem;font-size:.75rem;font-weight:600;">↺ Sin fichada</span>
                            @elseif($row['accion'] === 'ya_tiene')
                                <span style="background:#f3f4f6;color:#6b7280;padding:.15rem .55rem;border-radius:.25rem;font-size:.75rem;">Ya tiene fichada</span>
                            @else
                                <span style="background:#ffedd5;color:#c2410c;padding:.15rem .55rem;border-radius:.25rem;font-size:.75rem;">Ausencia</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
    @endif

</div>
</x-filament-panels::page>
