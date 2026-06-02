<x-filament-panels::page>

@php
    $datos     = $this->getDatos();
    $objetivos = $datos['objetivos'];
    $totalGen  = $datos['total'];

    $mesesNombres = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
                     'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];

    $hhMM = function(float $h): string {
        if ($h <= 0) return '—';
        $m = (int) round($h * 60);
        return sprintf('%d:%02d', intdiv($m, 60), $m % 60);
    };

    $pct = fn(float $noct, float $total): string =>
        $total > 0 ? round(($noct / $total) * 100, 1) . '%' : '—';
@endphp

<div class="page-container">

    {{-- ═══ NAVEGACIÓN DE MES ═════════════════════════════════════════ --}}
    <div class="filter-bar">
        <button wire:click="mesAnterior" class="btn btn-secondary">‹ Anterior</button>

        <span style="font-size:1.1rem;font-weight:700;color:var(--color-primary)">
            {{ $mesesNombres[$mes] }} {{ $anio }}
        </span>

        <button wire:click="mesSiguiente" class="btn btn-secondary">Siguiente ›</button>

        <div style="margin-left:auto;">
            <button wire:click="exportarExcel" class="btn btn-success">⬇ Exportar Excel</button>
        </div>
    </div>

    {{-- ═══ CARDS TOTALES GENERALES ════════════════════════════════════ --}}
    @php $r = $totalGen['real']; $p = $totalGen['proy']; @endphp
    <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:.75rem;margin-bottom:1.5rem;">

        <div class="stat-card">
            <span class="stat-value" style="color:var(--color-primary)">{{ count($objetivos) }}</span>
            <span class="stat-label">Objetivos</span>
        </div>

        <div class="stat-card" style="position:relative;">
            <span class="stat-value" style="color:#0369a1">{{ $hhMM($r['diurnas']) }}</span>
            <span class="stat-label">Diurnas reales</span>
            <span class="stat-sub" style="color:#6b7280;">proy: {{ $hhMM($p['diurnas']) }}</span>
        </div>

        <div class="stat-card">
            <span class="stat-value" style="color:#7c3aed">{{ $hhMM($r['nocturnas']) }}</span>
            <span class="stat-label">Nocturnas reales</span>
            <span class="stat-sub" style="color:#6b7280;">proy: {{ $hhMM($p['nocturnas']) }}</span>
        </div>

        <div class="stat-card">
            <span class="stat-value" style="color:#dc2626">{{ $hhMM($r['feriado']) }}</span>
            <span class="stat-label">Feriado reales</span>
            <span class="stat-sub" style="color:#6b7280;">proy: {{ $hhMM($p['feriado']) }}</span>
        </div>

        <div class="stat-card">
            <span class="stat-value" style="color:#059669">{{ $hhMM($r['total']) }}</span>
            <span class="stat-label">Total reales</span>
            <span class="stat-sub" style="color:#6b7280;">proy: {{ $hhMM($p['total']) }}</span>
        </div>

    </div>

    @if(empty($objetivos))
        <div style="text-align:center;padding:3rem;color:#6b7280;">
            Sin datos para {{ $mesesNombres[$mes] }} {{ $anio }}.
        </div>
    @else

    {{-- ═══ TABLA POR OBJETIVO ═════════════════════════════════════════ --}}
    @foreach($objetivos as $obj)
    @php $sub = $obj['subtotal']; $sr = $sub['real']; $sp = $sub['proy']; @endphp

    <div style="margin-bottom:1.5rem;border:1px solid #e5e7eb;border-radius:.75rem;overflow:hidden;">

        {{-- Header objetivo --}}
        <div style="background:#1e3a5f;padding:.6rem 1rem;display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;">
            <span style="color:#fff;font-weight:700;font-size:.9rem;">{{ $obj['nombre'] }}</span>
            <span style="background:rgba(255,255,255,.15);color:#fff;font-size:.75rem;padding:2px 10px;border-radius:999px;">
                {{ count($obj['empleados']) }} empleado{{ count($obj['empleados']) !== 1 ? 's' : '' }}
            </span>
            <span style="margin-left:auto;display:flex;gap:1.5rem;font-size:.78rem;">
                <span style="color:#93c5fd;">Real: <strong>{{ $hhMM($sr['total']) }}</strong></span>
                <span style="color:#fde68a;">Proy: <strong>{{ $hhMM($sp['total']) }}</strong></span>
            </span>
        </div>

        {{-- Tabla --}}
        <div style="overflow-x:auto;">
        <table style="width:100%;border-collapse:collapse;font-size:.8rem;">
            <thead>
                <tr style="background:#f1f5f9;">
                    <th rowspan="2" style="text-align:left;padding:5px 10px;border-bottom:2px solid #e2e8f0;color:#475569;font-size:.7rem;text-transform:uppercase;vertical-align:bottom;">Empleado</th>
                    {{-- Proyectado --}}
                    <th colspan="6" style="text-align:center;padding:4px 8px;border-bottom:1px solid #fbbf24;color:#92400e;font-size:.7rem;background:#fffbeb;border-left:2px solid #fbbf24;">PROYECTADO</th>
                    {{-- Real --}}
                    <th colspan="6" style="text-align:center;padding:4px 8px;border-bottom:1px solid #3b82f6;color:#1e40af;font-size:.7rem;background:#eff6ff;border-left:2px solid #3b82f6;">REAL</th>
                </tr>
                <tr style="background:#f8fafc;">
                    {{-- Proyectado cols --}}
                    <th style="text-align:center;padding:4px 8px;border-bottom:2px solid #e2e8f0;color:#92400e;font-size:.68rem;background:#fffbeb;border-left:2px solid #fbbf24;">Días</th>
                    <th style="text-align:center;padding:4px 8px;border-bottom:2px solid #e2e8f0;color:#92400e;font-size:.68rem;background:#fffbeb;">Diurnas</th>
                    <th style="text-align:center;padding:4px 8px;border-bottom:2px solid #e2e8f0;color:#92400e;font-size:.68rem;background:#fffbeb;">Noct.</th>
                    <th style="text-align:center;padding:4px 8px;border-bottom:2px solid #e2e8f0;color:#92400e;font-size:.68rem;background:#fffbeb;">Feriado</th>
                    <th style="text-align:center;padding:4px 8px;border-bottom:2px solid #e2e8f0;color:#92400e;font-size:.68rem;background:#fffbeb;">Total</th>
                    <th style="text-align:center;padding:4px 8px;border-bottom:2px solid #e2e8f0;color:#92400e;font-size:.68rem;background:#fffbeb;font-weight:700;">Pagadas</th>
                    {{-- Real cols --}}
                    <th style="text-align:center;padding:4px 8px;border-bottom:2px solid #e2e8f0;color:#1e40af;font-size:.68rem;background:#eff6ff;border-left:2px solid #3b82f6;">Días</th>
                    <th style="text-align:center;padding:4px 8px;border-bottom:2px solid #e2e8f0;color:#1e40af;font-size:.68rem;background:#eff6ff;">Diurnas</th>
                    <th style="text-align:center;padding:4px 8px;border-bottom:2px solid #e2e8f0;color:#1e40af;font-size:.68rem;background:#eff6ff;">Noct.</th>
                    <th style="text-align:center;padding:4px 8px;border-bottom:2px solid #e2e8f0;color:#1e40af;font-size:.68rem;background:#eff6ff;">Feriado</th>
                    <th style="text-align:center;padding:4px 8px;border-bottom:2px solid #e2e8f0;color:#1e40af;font-size:.68rem;background:#eff6ff;">Total</th>
                    <th style="text-align:center;padding:4px 8px;border-bottom:2px solid #e2e8f0;color:#1e40af;font-size:.68rem;background:#eff6ff;font-weight:700;">Pagadas</th>
                </tr>
            </thead>
            <tbody>
                @foreach($obj['empleados'] as $i => $emp)
                @php
                    $er = $emp['real']; $ep = $emp['proy'];
                    $bg = $i % 2 === 0 ? '#fff' : '#f9fafb';
                @endphp
                <tr style="background:{{ $bg }};">
                    <td style="padding:5px 10px;border-bottom:1px solid #f3f4f6;font-weight:500;white-space:nowrap;">{{ $emp['nombre'] }}</td>
                    {{-- Proyectado --}}
                    <td style="padding:5px 8px;border-bottom:1px solid #f3f4f6;text-align:center;color:#92400e;border-left:2px solid #fde68a;">{{ $ep['dias'] ?: '—' }}</td>
                    <td style="padding:5px 8px;border-bottom:1px solid #f3f4f6;text-align:center;color:#92400e;">{{ $hhMM($ep['diurnas']) }}</td>
                    <td style="padding:5px 8px;border-bottom:1px solid #f3f4f6;text-align:center;color:#92400e;">{{ $hhMM($ep['nocturnas']) }}</td>
                    <td style="padding:5px 8px;border-bottom:1px solid #f3f4f6;text-align:center;color:#b45309;">{{ $hhMM($ep['feriado']) }}</td>
                    <td style="padding:5px 8px;border-bottom:1px solid #f3f4f6;text-align:center;font-weight:700;color:#92400e;">{{ $hhMM($ep['total']) }}</td>
                    <td style="padding:5px 8px;border-bottom:1px solid #f3f4f6;text-align:center;font-weight:700;color:#b45309;background:#fefce8;">{{ $hhMM($ep['pagadas']) }}</td>
                    {{-- Real --}}
                    <td style="padding:5px 8px;border-bottom:1px solid #f3f4f6;text-align:center;color:#1e40af;border-left:2px solid #bfdbfe;">{{ $er['dias'] ?: '—' }}</td>
                    <td style="padding:5px 8px;border-bottom:1px solid #f3f4f6;text-align:center;color:#0369a1;">{{ $hhMM($er['diurnas']) }}</td>
                    <td style="padding:5px 8px;border-bottom:1px solid #f3f4f6;text-align:center;color:#7c3aed;">{{ $hhMM($er['nocturnas']) }}</td>
                    <td style="padding:5px 8px;border-bottom:1px solid #f3f4f6;text-align:center;color:#dc2626;">{{ $hhMM($er['feriado']) }}</td>
                    <td style="padding:5px 8px;border-bottom:1px solid #f3f4f6;text-align:center;font-weight:700;color:#059669;">{{ $hhMM($er['total']) }}</td>
                    <td style="padding:5px 8px;border-bottom:1px solid #f3f4f6;text-align:center;font-weight:700;color:#047857;background:#f0fdf4;">{{ $hhMM($er['pagadas']) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background:#1e3a5f;">
                    <td style="padding:6px 10px;color:#fff;font-weight:700;font-size:.8rem;">SUBTOTAL</td>
                    <td style="padding:6px 8px;text-align:center;color:#fde68a;font-weight:700;border-left:2px solid #fbbf24;">{{ $sp['dias'] }}</td>
                    <td style="padding:6px 8px;text-align:center;color:#fde68a;font-weight:700;">{{ $hhMM($sp['diurnas']) }}</td>
                    <td style="padding:6px 8px;text-align:center;color:#fde68a;font-weight:700;">{{ $hhMM($sp['nocturnas']) }}</td>
                    <td style="padding:6px 8px;text-align:center;color:#fde68a;font-weight:700;">{{ $hhMM($sp['feriado']) }}</td>
                    <td style="padding:6px 8px;text-align:center;color:#fde68a;font-weight:700;">{{ $hhMM($sp['total']) }}</td>
                    <td style="padding:6px 8px;text-align:center;color:#fcd34d;font-weight:700;">{{ $hhMM($sp['pagadas']) }}</td>
                    <td style="padding:6px 8px;text-align:center;color:#93c5fd;font-weight:700;border-left:2px solid #3b82f6;">{{ $sr['dias'] }}</td>
                    <td style="padding:6px 8px;text-align:center;color:#93c5fd;font-weight:700;">{{ $hhMM($sr['diurnas']) }}</td>
                    <td style="padding:6px 8px;text-align:center;color:#c4b5fd;font-weight:700;">{{ $hhMM($sr['nocturnas']) }}</td>
                    <td style="padding:6px 8px;text-align:center;color:#fca5a5;font-weight:700;">{{ $hhMM($sr['feriado']) }}</td>
                    <td style="padding:6px 8px;text-align:center;color:#6ee7b7;font-weight:700;">{{ $hhMM($sr['total']) }}</td>
                    <td style="padding:6px 8px;text-align:center;color:#a7f3d0;font-weight:700;">{{ $hhMM($sr['pagadas']) }}</td>
                </tr>
            </tfoot>
        </table>
        </div>
    </div>
    @endforeach

    {{-- ═══ TOTAL GENERAL ══════════════════════════════════════════════ --}}
    <div style="background:#1e3a5f;border-radius:.75rem;padding:.75rem 1.25rem;display:flex;align-items:center;gap:2rem;flex-wrap:wrap;margin-top:.5rem;">
        <span style="color:#fff;font-weight:700;">TOTAL GENERAL</span>
        <span style="color:#fde68a;font-size:.85rem;">
            Proy — Días:{{ $p['dias'] }} · D:{{ $hhMM($p['diurnas']) }} · N:{{ $hhMM($p['nocturnas']) }} · F:{{ $hhMM($p['feriado']) }} · Total:<strong>{{ $hhMM($p['total']) }}</strong> · Pag:<strong>{{ $hhMM($p['pagadas']) }}</strong>
        </span>
        <span style="color:#93c5fd;font-size:.85rem;margin-left:auto;">
            Real — Días:{{ $r['dias'] }} · D:{{ $hhMM($r['diurnas']) }} · N:{{ $hhMM($r['nocturnas']) }} · F:{{ $hhMM($r['feriado']) }} · Total:<strong style="color:#6ee7b7;">{{ $hhMM($r['total']) }}</strong> · Pag:<strong style="color:#a7f3d0;">{{ $hhMM($r['pagadas']) }}</strong>
        </span>
    </div>

    @endif

</div>

</x-filament-panels::page>
