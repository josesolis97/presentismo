<x-filament-panels::page>

<div class="page-container">

    @if($fase === 'seleccion')
    <div class="card" style="max-width:520px;">
        <div class="card-header">
            <span class="card-title">Auditar fichadas vs programaciones</span>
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
                Detecta fichadas que no coinciden con su programación: días FRANCO con fichada cargada, y turnos con horario distinto al programado.
            </p>

            <div>
                <button wire:click="verPreview" wire:loading.attr="disabled" class="btn btn-primary" style="min-width:160px;">
                    <span wire:loading.remove wire:target="verPreview">Auditar →</span>
                    <span wire:loading wire:target="verPreview">Analizando…</span>
                </button>
            </div>
        </div>
    </div>

    @else
    @php
        $franco  = $this->totalFranco();
        $horario = $this->totalHorario();
        $total   = count($preview);

        // Agrupar por empleado para el resumen
        $porEmp = collect($preview)->groupBy('empleado_id');
    @endphp

    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;margin-bottom:1rem;">
        <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
            @if($total === 0)
                <span style="background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;padding:.3rem .75rem;border-radius:.375rem;font-size:.82rem;font-weight:600;">
                    ✓ Sin inconsistencias en el período
                </span>
            @else
                @if($franco > 0)
                <span style="background:#fff1f2;color:#be123c;border:1px solid #fecdd3;padding:.3rem .75rem;border-radius:.375rem;font-size:.82rem;font-weight:600;">
                    ✗ {{ $franco }} FRANCO con fichada
                </span>
                @endif
                @if($horario > 0)
                <span style="background:#fff7ed;color:#c2410c;border:1px solid #fed7aa;padding:.3rem .75rem;border-radius:.375rem;font-size:.82rem;font-weight:600;">
                    ⚠ {{ $horario }} horario incorrecto
                </span>
                @endif
                <span style="background:#f9fafb;color:#374151;border:1px solid #e5e7eb;padding:.3rem .75rem;border-radius:.375rem;font-size:.82rem;">
                    {{ $porEmp->count() }} empleado(s) afectado(s)
                </span>
            @endif
        </div>
        <div style="display:flex;gap:.5rem;">
            <button wire:click="volver" class="btn btn-sm btn-secondary">← Volver</button>
            @if($total > 0)
            <button wire:click="ejecutar"
                    wire:confirm="¿Confirmar corrección de {{ $total }} inconsistencias? Se desactivarán las fichadas de días FRANCO y se actualizarán los horarios incorrectos."
                    wire:loading.attr="disabled"
                    class="btn btn-sm btn-primary" style="background:#dc2626;">
                <span wire:loading.remove wire:target="ejecutar">🔧 Corregir todo ({{ $total }})</span>
                <span wire:loading wire:target="ejecutar">Corrigiendo…</span>
            </button>
            @endif
        </div>
    </div>

    @if($total === 0)
    <div class="card" style="padding:2rem;text-align:center;color:var(--text-muted,#6b7280);">
        No se encontraron inconsistencias entre fichadas y programaciones en el período seleccionado.
    </div>
    @else
    @foreach($porEmp as $empId => $filas)
    @php $primera = $filas->first(); @endphp
    <div class="card" style="margin-bottom:1rem;">
        <div class="card-header" style="display:flex;align-items:center;gap:.75rem;">
            <span style="font-size:.75rem;color:var(--text-muted);font-family:monospace;">{{ $primera['legajo'] }}</span>
            <span class="card-title">{{ $primera['nombre'] }}</span>
            <span style="font-size:.78rem;color:var(--text-muted);">{{ $primera['sector'] }}</span>
            <span style="margin-left:auto;background:#fee2e2;color:#991b1b;padding:.15rem .55rem;border-radius:.25rem;font-size:.75rem;font-weight:600;">
                {{ $filas->count() }} problema(s)
            </span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Problema</th>
                        <th class="center">Programado</th>
                        <th class="center">Fichada actual</th>
                        <th class="center">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($filas as $row)
                    <tr style="{{ $row['tipo'] === 'franco' ? 'background:#fff1f2;' : 'background:#fff7ed;' }}">
                        <td style="white-space:nowrap;font-size:.82rem;">
                            <span style="font-weight:500;">{{ \Carbon\Carbon::parse($row['fecha'])->format('d/m/Y') }}</span>
                            <span style="color:var(--text-muted);margin-left:.3rem;">{{ $row['dia'] }}</span>
                        </td>
                        <td>
                            @if($row['tipo'] === 'franco')
                                <span style="background:#fee2e2;color:#991b1b;padding:.15rem .5rem;border-radius:.25rem;font-size:.75rem;font-weight:600;">FRANCO con fichada</span>
                            @else
                                <span style="background:#ffedd5;color:#9a3412;padding:.15rem .5rem;border-radius:.25rem;font-size:.75rem;font-weight:600;">Horario incorrecto</span>
                            @endif
                        </td>
                        <td class="center" style="font-family:monospace;font-size:.82rem;">
                            {{ $row['prog_hrs'] }}
                        </td>
                        <td class="center" style="font-family:monospace;font-size:.82rem;color:#dc2626;">
                            {{ $row['fich_hrs'] }}
                        </td>
                        <td class="center" style="font-size:.78rem;">
                            @if($row['tipo'] === 'franco')
                                Desactivar fichada
                            @else
                                Actualizar a {{ $row['prog_hrs'] }}
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endforeach
    @endif
    @endif

</div>
</x-filament-panels::page>
