<x-filament-panels::page>

@php
    $hhMM = function(float $h): string {
        if ($h <= 0) return '—';
        $m = (int) round($h * 60);
        return sprintf('%d:%02d', intdiv($m, 60), $m % 60);
    };
@endphp

<div class="page-container">

    {{-- TABLA DE MESES --}}
    <div class="card">
        <div class="card-header">
            <span class="card-title">Estado de Meses</span>
            <span style="font-size:.75rem;color:var(--text-placeholder)">Últimos 24 meses</span>
        </div>
        <div class="table-wrap">
            <table class="data-table subtle">
                <thead>
                    <tr>
                        <th>Período</th>
                        <th>Estado</th>
                        <th>Cerrado por</th>
                        <th>Fecha de cierre</th>
                        <th class="right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($this->getMeses() as $m)
                    <tr>
                        <td style="font-weight:500">{{ ucfirst($m['nombre']) }}</td>
                        <td>
                            @if($m['estado'] === 'cerrado')
                                <span class="badge badge-danger">🔒 Cerrado</span>
                            @elseif($m['estado'] === 'reabierto')
                                <span class="badge badge-warning">🔓 Reabierto</span>
                            @else
                                <span class="badge badge-success">✓ Abierto</span>
                            @endif
                        </td>
                        <td style="font-size:.85rem;color:var(--text-muted)">{{ $m['cerrado_por'] ?? '—' }}</td>
                        <td style="font-size:.85rem;color:var(--text-muted)">{{ $m['cerrado_at'] ?? '—' }}</td>
                        <td class="right">
                            <div style="display:flex;align-items:center;justify-content:flex-end;gap:.375rem;flex-wrap:wrap;">
                                @if($m['estado'] === 'reabierto' && auth()->user()?->hasAnyRole(['super_admin', 'rrhh']))
                                    <button wire:click="reprocesarMes({{ $m['anio'] }}, {{ $m['mes'] }})"
                                        wire:confirm="¿Aplicar todos los turnos programados sin fichada en {{ $m['nombre'] }}? Se crearán las fichadas faltantes."
                                        wire:loading.attr="disabled"
                                        class="btn btn-sm"
                                        style="background:#7c3aed;color:#fff;"
                                        title="Crear fichadas para los turnos que no fueron aplicados">
                                        ⚙ Reprocesar
                                    </button>
                                @endif

                                @if($m['estado'] !== 'cerrado' && auth()->user()?->hasAnyRole(['super_admin', 'rrhh']))
                                    <button wire:click="cerrarMes({{ $m['anio'] }}, {{ $m['mes'] }})"
                                        wire:confirm="¿Confirma el cierre de {{ $m['nombre'] }}? Se generará el resumen de horas y ausencias."
                                        class="btn btn-sm btn-danger">
                                        🔒 Cerrar
                                    </button>
                                @endif

                                @if($m['tiene_resumen'])
                                    <button wire:click="verResumen({{ $m['anio'] }}, {{ $m['mes'] }})"
                                        class="btn btn-sm btn-info">
                                        📊 Ver resumen
                                    </button>
                                    <button wire:click="exportarResumen({{ $m['anio'] }}, {{ $m['mes'] }})"
                                        class="btn btn-sm btn-success">
                                        ⬇ Resumen
                                    </button>
                                    <button wire:click="exportarPorEmpleado({{ $m['anio'] }}, {{ $m['mes'] }})"
                                        class="btn btn-sm"
                                        style="background:#6366f1;color:#fff;"
                                        title="Excel con una hoja por empleado">
                                        📋 Excel ind.
                                    </button>
                                    <a href="/admin/imprimir-empleados/{{ $m['anio'] }}/{{ $m['mes'] }}"
                                        target="_blank"
                                        class="btn btn-sm"
                                        style="background:#0d9488;color:#fff;"
                                        title="Ver e imprimir reporte por empleado (PDF)">
                                        🖨 Imprimir
                                    </a>
                                @endif

                                @if($m['estado'] === 'cerrado' && auth()->user()?->hasAnyRole(['super_admin', 'rrhh']))
                                    <button onclick="document.getElementById('reabrir-{{ $m['anio'] }}-{{ $m['mes'] }}').classList.toggle('hidden')"
                                        class="btn btn-sm btn-warning">
                                        🔓 Reabrir
                                    </button>
                                @endif
                            </div>

                            @if($m['estado'] === 'cerrado' && auth()->user()?->hasAnyRole(['super_admin', 'rrhh']))
                            <div id="reabrir-{{ $m['anio'] }}-{{ $m['mes'] }}" class="hidden reopen-form" style="text-align:left;">
                                <textarea wire:model="motivoReapertura" rows="2"
                                    placeholder="Motivo de reapertura (mínimo 10 caracteres)..."></textarea>
                                <div style="display:flex;gap:.5rem;">
                                    <button wire:click="reabrirMes({{ $m['anio'] }}, {{ $m['mes'] }})"
                                        wire:confirm="¿Confirma la reapertura del mes? Las fichadas volverán a ser editables."
                                        class="btn btn-sm btn-warning">Confirmar reapertura</button>
                                    <button onclick="document.getElementById('reabrir-{{ $m['anio'] }}-{{ $m['mes'] }}').classList.add('hidden')"
                                        class="btn btn-sm btn-secondary">Cancelar</button>
                                </div>
                            </div>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL RESUMEN --}}
    @if($mesResumen)
    @php
        $datosResumen  = $this->getResumenActual();
        $obsxEmp       = $this->getObservacionesMes();
        $ausxEmp       = $this->getAusenciasMes();
        [$anioRes, $mesRes] = explode('-', $mesResumen);
        $meses = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
        $tituloResumen = ($meses[(int)$mesRes] ?? '') . ' ' . $anioRes;
        $cantSinRegistro = count(array_filter($datosResumen, fn($f) => $f['dias_trabajados'] == 0 && ($f['dias_ausencia_total'] ?? 0) == 0));
    @endphp
    <div class="modal-overlay" wire:click.self="cerrarResumen">
        <div class="modal-box">
            <div class="modal-title">
                <span>📊 Resumen — {{ $tituloResumen }}</span>
                <button wire:click="cerrarResumen" class="btn btn-sm btn-secondary">✕ Cerrar</button>
            </div>

            @if($cantSinRegistro > 0)
            <div style="background:#fef3c7;border:1px solid #f59e0b;border-radius:.5rem;padding:.6rem 1rem;margin-bottom:.75rem;font-size:.85rem;color:#92400e;">
                ⚠ <strong>{{ $cantSinRegistro }} empleado(s) sin registro</strong> — sin fichadas ni ausencias en el período. Revisalos antes de cerrar.
            </div>
            @endif

            @if(count($datosResumen))
            @php
                $ausenciaLabels = \App\Models\Ausencia::tipos();
                $ausenciaColores = [
                    'vacaciones'             => ['bg'=>'#f0fdf4','c'=>'#15803d','b'=>'#bbf7d0'],
                    'licencia_medica'        => ['bg'=>'#eff6ff','c'=>'#1d4ed8','b'=>'#bfdbfe'],
                    'licencia_con_goce'      => ['bg'=>'#eff6ff','c'=>'#1d4ed8','b'=>'#bfdbfe'],
                    'licencia_sin_goce'      => ['bg'=>'#fefce8','c'=>'#a16207','b'=>'#fde68a'],
                    'art'                    => ['bg'=>'#fff7ed','c'=>'#c2410c','b'=>'#fed7aa'],
                    'ausencia_injustificada' => ['bg'=>'#fff1f2','c'=>'#be123c','b'=>'#fecdd3'],
                    'ausencia_justificada'   => ['bg'=>'#f0f9ff','c'=>'#0369a1','b'=>'#bae6fd'],
                    'default'                => ['bg'=>'#f9fafb','c'=>'#374151','b'=>'#e5e7eb'],
                ];
            @endphp
            <div class="table-wrap">
                <table class="data-table" style="min-width:960px;">
                    <thead>
                        <tr>
                            <th>Legajo</th>
                            <th>Apellido</th>
                            <th>Nombre</th>
                            <th>Sector</th>
                            <th class="center">Días Trab.</th>
                            <th class="center">Hs. Ord.</th>
                            <th class="center">Hs. 50%</th>
                            <th class="center">Hs. 100%</th>
                            <th class="center" title="Horas que superan las 200hs mensuales">+200hs</th>
                            <th class="center">Franco</th>
                            <th class="center">Aus. Total</th>
                            <th class="center">Tardanzas</th>
                            <th class="center">Min. Tard.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($datosResumen as $fila)
                        @php
                            $aus         = $fila['ausencias_por_tipo'] ?? [];
                            $hsAus       = $fila['horas_ausencia_por_tipo'] ?? [];
                            $sinRegistro = $fila['dias_trabajados'] == 0 && ($fila['dias_ausencia_total'] ?? 0) == 0;
                            $tieneAusHoras = array_sum($hsAus) > 0;
                            $totalHsFila = ($fila['horas_ordinarias'] ?? 0) + ($fila['horas_extra_50'] ?? 0) + ($fila['horas_extra_100'] ?? 0);
                            $excedente200 = max(0.0, $totalHsFila - 200.0);
                        @endphp
                        <tr @if($sinRegistro) style="background:#fef9c3;" @endif>
                            <td class="font-mono text-xs" style="color:var(--text-muted)">{{ $fila['legajo'] }}</td>
                            <td style="font-weight:500">
                                {{ strtoupper($fila['apellido']) }}
                                @if($sinRegistro)
                                    <span style="display:inline-block;margin-left:.35rem;background:#f59e0b;color:#fff;font-size:.65rem;font-weight:700;padding:1px 6px;border-radius:999px;vertical-align:middle;">SIN REGISTRO</span>
                                @endif
                            </td>
                            <td>{{ $fila['nombre'] }}</td>
                            <td style="font-size:.78rem;color:var(--text-muted)">{{ $fila['sector'] ?? '' }}</td>
                            <td class="center">{{ $fila['dias_trabajados'] }}</td>
                            <td class="center">{{ $hhMM($fila['horas_ordinarias']) }}</td>
                            <td class="center">{{ $fila['horas_extra_50'] > 0 ? $hhMM($fila['horas_extra_50']) : '—' }}</td>
                            <td class="center">{{ $fila['horas_extra_100'] > 0 ? $hhMM($fila['horas_extra_100']) : '—' }}</td>
                            <td class="center" style="{{ $excedente200 > 0 ? 'font-weight:700;color:#dc2626;' : 'color:#d1d5db;' }}">
                                {{ $excedente200 > 0 ? $hhMM($excedente200) : '—' }}
                            </td>
                            <td class="center" style="color:#6b7280;">{{ ($fila['dias_franco'] ?? 0) ?: '—' }}</td>
                            <td class="center">{{ $fila['dias_ausencia_total'] ?: '—' }}</td>
                            <td class="center">{{ ($fila['cant_tardanzas'] ?? 0) ?: '—' }}</td>
                            <td class="center">{{ ($fila['min_tardanza_total'] ?? 0) > 0 ? ($fila['min_tardanza_total'].' min') : '—' }}</td>
                        </tr>
                        @if($tieneAusHoras)
                        <tr style="background:#fafafa;border-top:none;">
                            <td colspan="4" style="border-top:none;padding-top:0;"></td>
                            <td colspan="9" style="border-top:none;padding:.25rem .5rem .5rem;">
                                <div style="display:flex;flex-wrap:wrap;gap:.3rem;">
                                    @foreach($hsAus as $tipo => $horas)
                                    @php
                                        $col = $ausenciaColores[$tipo] ?? $ausenciaColores['default'];
                                        $lbl = $ausenciaLabels[$tipo] ?? $tipo;
                                        $dias = $aus[$tipo] ?? 0;
                                    @endphp
                                    <span style="display:inline-flex;align-items:center;gap:.25rem;padding:.15rem .5rem;border-radius:.375rem;font-size:.72rem;font-weight:600;background:{{ $col['bg'] }};color:{{ $col['c'] }};border:1px solid {{ $col['b'] }};">
                                        {{ $lbl }}: {{ $dias }}d · {{ $hhMM($horas) }}
                                    </span>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                        @endif
                        {{-- Sub-fila: detalle de ausencias (tipo + fechas + motivo) --}}
                        @php $ausDetalle = $ausxEmp[$fila['empleado_id']] ?? []; @endphp
                        @if(count($ausDetalle))
                        <tr style="background:#f0f9ff;border-top:none;">
                            <td colspan="4" style="border-top:none;padding-top:0;"></td>
                            <td colspan="9" style="border-top:none;padding:.25rem .5rem .5rem;">
                                <div style="display:flex;flex-wrap:wrap;gap:.3rem;align-items:flex-start;">
                                    <span style="font-size:.68rem;font-weight:700;color:#0369a1;text-transform:uppercase;letter-spacing:.04em;padding:.15rem 0;white-space:nowrap;">📋 Justificaciones:</span>
                                    @foreach($ausDetalle as $ad)
                                    @php
                                        $adCol = $ausenciaColores[$ad['tipo']] ?? $ausenciaColores['default'];
                                    @endphp
                                    <span style="display:inline-flex;align-items:center;gap:.3rem;padding:.15rem .55rem;border-radius:.375rem;font-size:.72rem;background:{{ $adCol['bg'] }};color:{{ $adCol['c'] }};border:1px solid {{ $adCol['b'] }};">
                                        <span style="font-weight:700;">{{ $ad['label'] }}</span>
                                        <span style="opacity:.75;">{{ $ad['desde'] }}@if($ad['desde'] !== $ad['hasta']) – {{ $ad['hasta'] }}@endif</span>
                                        @if($ad['motivo'])
                                            <span style="opacity:.6;">·</span>
                                            <span style="font-style:italic;">{{ $ad['motivo'] }}</span>
                                        @endif
                                        @if($ad['pendiente'])
                                            <span style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;border-radius:3px;padding:0 4px;font-size:.65rem;font-weight:700;">PEND</span>
                                        @endif
                                    </span>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                        @endif
                        @php $obsEmp = $obsxEmp[$fila['empleado_id']] ?? []; @endphp
                        @if(count($obsEmp))
                        <tr style="background:#fefce8;border-top:none;">
                            <td colspan="4" style="border-top:none;padding-top:0;"></td>
                            <td colspan="9" style="border-top:none;padding:.25rem .5rem .5rem;">
                                <div style="display:flex;flex-wrap:wrap;gap:.3rem;align-items:flex-start;">
                                    <span style="font-size:.68rem;font-weight:700;color:#92400e;text-transform:uppercase;letter-spacing:.04em;padding:.15rem 0;white-space:nowrap;">💬 Novedades:</span>
                                    @foreach($obsEmp as $obs)
                                    <span style="display:inline-flex;align-items:center;gap:.3rem;padding:.15rem .5rem;border-radius:.375rem;font-size:.72rem;background:#fef9c3;color:#78350f;border:1px solid #fde68a;">
                                        <span style="font-weight:700;color:#92400e;">{{ $obs['fecha'] }}</span>
                                        {{ $obs['observacion'] }}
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
                <div class="empty-state">
                    <div style="font-size:.9rem;">Sin datos de fichadas para este período.</div>
                </div>
            @endif
        </div>
    </div>
    @endif

</div>
</x-filament-panels::page>
