<x-filament-widgets::widget>

@php
    $vencimientos = $this->getVencimientos();
    $mes = \Carbon\Carbon::now()->locale('es')->isoFormat('MMMM YYYY');

    $badgeTipo = fn(string $key): string => match(true) {
        $key === 'vacaciones'                          => 'badge-teal',
        $key === 'art'                                 => 'badge-danger',
        in_array($key, ['maternidad', 'paternidad'])   => 'badge-purple',
        str_starts_with($key, 'licencia')              => 'badge-info',
        default                                        => 'badge-gray',
    };

    $urgencia = fn(int $dias): string => match(true) {
        $dias <= 3  => 'badge-danger',
        $dias <= 7  => 'badge-warning',
        default     => 'badge-info',
    };
@endphp

<div class="card" style="margin-top:0;">

    <div class="card-header" style="justify-content:space-between;align-items:center;">
        <span class="card-title" style="display:flex;align-items:center;gap:.5rem;">
            🔔 Vencimientos — {{ ucfirst($mes) }}
        </span>
        <span class="badge badge-gray" style="font-size:.75rem;">
            {{ count($vencimientos) }} registro(s)
        </span>
    </div>

    @if(count($vencimientos))
    <div class="table-wrap">
        <table class="data-table" style="min-width:400px;">
            <thead>
                <tr>
                    <th>Empleado</th>
                    <th>Sector</th>
                    <th>Tipo</th>
                    <th class="center" style="width:100px">Vence</th>
                    <th class="center" style="width:90px">Días rest.</th>
                </tr>
            </thead>
            <tbody>
                @foreach($vencimientos as $v)
                @php
                    $rowCss = $v['dias'] <= 3 ? 'row-ausente' : ($v['dias'] <= 7 ? 'row-tardanza' : '');
                @endphp
                <tr class="{{ $rowCss }}">
                    <td style="font-weight:500;color:var(--text-primary);font-size:.85rem;">
                        {{ $v['empleado'] }}
                    </td>
                    <td style="font-size:.78rem;color:var(--text-muted);">{{ $v['sector'] }}</td>
                    <td>
                        <span class="badge {{ $badgeTipo($v['tipo_key']) }}" style="font-size:.75rem;">
                            {{ $v['tipo'] }}
                        </span>
                    </td>
                    <td class="center" style="font-size:.78rem;font-family:monospace;color:var(--text-muted);">
                        {{ $v['fecha_fin'] }}
                    </td>
                    <td class="center">
                        <span class="badge {{ $urgencia($v['dias']) }}" style="font-size:.75rem;">
                            @if($v['dias'] === 0)
                                hoy
                            @elseif($v['dias'] === 1)
                                mañana
                            @else
                                {{ $v['dias'] }} días
                            @endif
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="empty-state" style="padding:1.5rem;">
        <div class="empty-state-icon" style="font-size:1.5rem;">✅</div>
        <div style="font-size:.85rem;font-weight:500;">Sin vencimientos este mes</div>
    </div>
    @endif

</div>

</x-filament-widgets::widget>
