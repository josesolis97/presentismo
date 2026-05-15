<x-filament-panels::page>
<style>
.cm-table       { width:100%; border-collapse:collapse; font-size:.875rem; }
.cm-table th    { background:var(--bg-header); padding:8px 12px; text-align:left; font-weight:600; color:var(--text-secondary); border-bottom:2px solid var(--border-color); }
.cm-table td    { padding:8px 12px; border-bottom:1px solid var(--border-light); color:var(--text-secondary); }
.cm-table tr:hover td { background:var(--bg-hover); }
.badge-cerrado  { display:inline-flex;align-items:center;gap:4px;background:rgba(239,68,68,0.15);color:#dc2626;padding:2px 10px;border-radius:9999px;font-size:.78rem;font-weight:600; }
.badge-abierto  { display:inline-flex;align-items:center;gap:4px;background:rgba(34,197,94,0.15);color:#16a34a;padding:2px 10px;border-radius:9999px;font-size:.78rem;font-weight:600; }
.badge-reabierto{ display:inline-flex;align-items:center;gap:4px;background:rgba(245,158,11,0.15);color:#d97706;padding:2px 10px;border-radius:9999px;font-size:.78rem;font-weight:600; }
.btn-sm         { display:inline-flex;align-items:center;gap:4px;padding:4px 12px;border-radius:6px;font-size:.8rem;font-weight:500;cursor:pointer;border:1px solid transparent;transition:all .15s; }
.btn-cerrar     { background:#ef4444;color:#fff;border-color:#ef4444; }
.btn-cerrar:hover { background:#dc2626; }
.btn-ver        { background:#3b82f6;color:#fff;border-color:#3b82f6; }
.btn-ver:hover  { background:#2563eb; }
.btn-export     { background:#16a34a;color:#fff;border-color:#16a34a; }
.btn-export:hover { background:#15803d; }
.btn-reabrir    { background:#f59e0b;color:#fff;border-color:#f59e0b; }
.btn-reabrir:hover { background:#d97706; }
.btn-gray       { background:var(--bg-header);color:var(--text-secondary);border-color:var(--border-color); }
.btn-gray:hover { background:var(--bg-hover); }
.modal-overlay  { position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:50;display:flex;align-items:center;justify-content:center; }
.modal-box      { background:var(--bg-card);border-radius:1rem;padding:1.5rem;width:100%;max-width:960px;max-height:85vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.2); }
.modal-title    { font-size:1.1rem;font-weight:700;color:var(--text-primary);margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center; }
.res-table      { width:100%;border-collapse:collapse;font-size:.82rem; }
.res-table th   { background:var(--color-primary);color:#fff;padding:7px 10px;text-align:center;font-weight:600; }
.res-table td   { padding:6px 10px;border-bottom:1px solid var(--border-light);text-align:center;color:var(--text-secondary); }
.res-table td:nth-child(1),
.res-table td:nth-child(2),
.res-table td:nth-child(3) { text-align:left; }
.res-table tr:hover td { background:var(--bg-hover); }
.reabrir-form   { margin-top:.75rem;display:flex;flex-direction:column;gap:.5rem; }
.reabrir-form textarea { border:1px solid var(--border-color);border-radius:.5rem;padding:.5rem;font-size:.85rem;width:100%;background:var(--bg-card);color:var(--text-primary); }
</style>

<div class="space-y-6">

    {{-- TABLA DE MESES --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden" style="background:var(--bg-card);border-color:var(--border-color);">
        <div class="px-5 py-4 border-b flex items-center justify-between" style="border-color:var(--border-light);">
            <h2 class="font-semibold text-base" style="color:var(--text-primary);">Estado de Meses</h2>
            <span class="text-xs" style="color:var(--text-placeholder);">Últimos 24 meses</span>
        </div>
        <table class="cm-table">
            <thead>
                <tr>
                    <th>Período</th>
                    <th>Estado</th>
                    <th>Cerrado por</th>
                    <th>Fecha de cierre</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach($this->getMeses() as $m)
                <tr>
                    <td class="font-medium">{{ ucfirst($m['nombre']) }}</td>
                    <td>
                        @if($m['estado'] === 'cerrado')
                            <span class="badge-cerrado">🔒 Cerrado</span>
                        @elseif($m['estado'] === 'reabierto')
                            <span class="badge-reabierto">🔓 Reabierto</span>
                        @else
                            <span class="badge-abierto">✓ Abierto</span>
                        @endif
                    </td>
                    <td class="text-gray-500 text-sm">{{ $m['cerrado_por'] ?? '—' }}</td>
                    <td class="text-gray-500 text-sm">{{ $m['cerrado_at'] ?? '—' }}</td>
                    <td class="text-right">
                        <div class="flex items-center justify-end gap-2">
                            @if($m['estado'] !== 'cerrado' && auth()->user()?->hasAnyRole(['super_admin', 'rrhh']))
                                <button wire:click="cerrarMes({{ $m['anio'] }}, {{ $m['mes'] }})"
                                    wire:confirm="¿Confirma el cierre de {{ $m['nombre'] }}? Se generará el resumen de horas y ausencias."
                                    class="btn-sm btn-cerrar">
                                    🔒 Cerrar
                                </button>
                            @endif

                            @if($m['tiene_resumen'])
                                <button wire:click="verResumen({{ $m['anio'] }}, {{ $m['mes'] }})"
                                    class="btn-sm btn-ver">
                                    📊 Ver resumen
                                </button>
                                <button wire:click="exportarResumen({{ $m['anio'] }}, {{ $m['mes'] }})"
                                    class="btn-sm btn-export">
                                    ⬇ Resumen
                                </button>
                                <button wire:click="exportarPorEmpleado({{ $m['anio'] }}, {{ $m['mes'] }})"
                                    class="btn-sm"
                                    style="background:#6366f1;color:#fff;border-color:#6366f1;"
                                    title="Excel con una hoja por empleado">
                                    📋 Excel ind.
                                </button>
                                <a href="/admin/imprimir-empleados/{{ $m['anio'] }}/{{ $m['mes'] }}"
                                    target="_blank"
                                    class="btn-sm"
                                    style="background:#0d9488;color:#fff;border-color:#0d9488;text-decoration:none;"
                                    title="Ver e imprimir reporte por empleado (PDF)">
                                    🖨 Imprimir
                                </a>
                            @endif

                            @if($m['estado'] === 'cerrado' && auth()->user()?->hasAnyRole(['super_admin', 'rrhh']))
                                <button onclick="document.getElementById('reabrir-{{ $m['anio'] }}-{{ $m['mes'] }}').classList.toggle('hidden')"
                                    class="btn-sm btn-reabrir">
                                    🔓 Reabrir
                                </button>
                            @endif
                        </div>

                        {{-- Form de reapertura (oculto por defecto) --}}
                        @if($m['estado'] === 'cerrado' && auth()->user()?->hasAnyRole(['super_admin', 'rrhh']))
                        <div id="reabrir-{{ $m['anio'] }}-{{ $m['mes'] }}" class="hidden reabrir-form text-left">
                            <textarea wire:model="motivoReapertura" rows="2"
                                placeholder="Motivo de reapertura (mínimo 10 caracteres)..."></textarea>
                            <div class="flex gap-2">
                                <button wire:click="reabrirMes({{ $m['anio'] }}, {{ $m['mes'] }})"
                                    wire:confirm="¿Confirma la reapertura del mes? Las fichadas volverán a ser editables."
                                    class="btn-sm btn-reabrir">Confirmar reapertura</button>
                                <button onclick="document.getElementById('reabrir-{{ $m['anio'] }}-{{ $m['mes'] }}').classList.add('hidden')"
                                    class="btn-sm btn-gray">Cancelar</button>
                            </div>
                        </div>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- MODAL RESUMEN --}}
    @if($mesResumen)
    @php
        $datosResumen = $this->getResumenActual();
        [$anioRes, $mesRes] = explode('-', $mesResumen);
        $meses = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
        $tituloResumen = ($meses[(int)$mesRes] ?? '') . ' ' . $anioRes;
    @endphp
    <div class="modal-overlay" wire:click.self="cerrarResumen">
        <div class="modal-box">
            <div class="modal-title">
                <span>📊 Resumen — {{ $tituloResumen }}</span>
                <button wire:click="cerrarResumen" class="btn-sm btn-gray">✕ Cerrar</button>
            </div>

            @if(count($datosResumen))
            <div class="overflow-x-auto">
                <table class="res-table">
                    <thead>
                        <tr>
                            <th>Legajo</th>
                            <th>Apellido</th>
                            <th>Nombre</th>
                            <th>Sector</th>
                            <th>Días Trab.</th>
                            <th>Hs. Ord.</th>
                            <th>Hs. 50%</th>
                            <th>Hs. 100%</th>
                            <th>Aus. Total</th>
                            <th>Vac.</th>
                            <th>Enf.</th>
                            <th>ART</th>
                            <th>Tardanzas</th>
                            <th>Min. Tard.</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($datosResumen as $fila)
                        @php $aus = $fila['ausencias_por_tipo'] ?? []; @endphp
                        <tr>
                            <td class="font-mono text-xs" style="color:#6b7280">{{ $fila['legajo'] }}</td>
                            <td class="font-medium">{{ strtoupper($fila['apellido']) }}</td>
                            <td>{{ $fila['nombre'] }}</td>
                            <td style="font-size:.78rem;color:#6b7280">{{ $fila['sector'] ?? '' }}</td>
                            <td>{{ $fila['dias_trabajados'] }}</td>
                            <td>{{ number_format($fila['horas_ordinarias'], 2) }}</td>
                            <td>{{ $fila['horas_extra_50'] > 0 ? number_format($fila['horas_extra_50'], 2) : '—' }}</td>
                            <td>{{ $fila['horas_extra_100'] > 0 ? number_format($fila['horas_extra_100'], 2) : '—' }}</td>
                            <td>{{ $fila['dias_ausencia_total'] ?: '—' }}</td>
                            <td>{{ ($aus['vacaciones'] ?? 0) ?: '—' }}</td>
                            <td>{{ (($aus['licencia_medica'] ?? 0) + ($aus['enfermo'] ?? 0)) ?: '—' }}</td>
                            <td>{{ ($aus['art'] ?? 0) ?: '—' }}</td>
                            <td>{{ ($fila['cant_tardanzas'] ?? 0) ?: '—' }}</td>
                            <td>{{ ($fila['min_tardanza_total'] ?? 0) > 0 ? ($fila['min_tardanza_total'].' min') : '—' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <p class="text-gray-400 text-center py-8">Sin datos de fichadas para este período.</p>
            @endif
        </div>
    </div>
    @endif

</div>
</x-filament-panels::page>
