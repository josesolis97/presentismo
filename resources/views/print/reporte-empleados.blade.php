<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reporte Mensual — {{ $mesNombre }}</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: Arial, sans-serif; font-size: 9pt; color: #1a1a1a; background: #fff; }

/* ── Pantalla ── */
@media screen {
    body { background: #e5e7eb; padding: 20px; }
    .pagina { background: #fff; width: 210mm; margin: 0 auto 20px; padding: 12mm; box-shadow: 0 2px 12px rgba(0,0,0,.15); }
    .btn-imprimir {
        position: fixed; top: 12px; right: 12px; z-index: 100;
        background: #1e3a5f; color: #fff; border: none; padding: 9px 20px;
        border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;
        box-shadow: 0 2px 8px rgba(0,0,0,.2);
    }
    .btn-imprimir:hover { background: #1e40af; }
    .count-label { position: fixed; top: 12px; left: 12px; z-index:100; background:#fff; border:1px solid #e5e7eb; padding:6px 14px; border-radius:8px; font-size:12px; color:#6b7280; }
}

/* ── Impresión ── */
@media print {
    body { background: #fff; }
    .btn-imprimir, .count-label { display: none; }
    .pagina { width: 100%; padding: 8mm 10mm; page-break-after: always; page-break-inside: avoid; }
    .pagina:last-child { page-break-after: auto; }
}

/* ── Encabezado del reporte ── */
.rep-header-empresa {
    text-align: center;
    font-size: 11pt;
    font-weight: 700;
    color: #fff;
    background: #1e3a5f;
    padding: 5px 10px;
    border-radius: 4px 4px 0 0;
}
.rep-header-emp {
    text-align: center;
    font-size: 9.5pt;
    font-weight: 700;
    color: #1f2937;
    background: #e0f2fe;
    padding: 4px 10px;
    border: 1px solid #bfdbfe;
    border-top: none;
    margin-bottom: 6px;
    border-radius: 0 0 4px 4px;
}

/* ── Tabla de días ── */
table.dias {
    width: 100%;
    border-collapse: collapse;
    font-size: 8pt;
    margin-bottom: 4px;
}
table.dias th {
    background: #f1f5f9;
    color: #374151;
    font-weight: 700;
    padding: 4px 5px;
    border: 1px solid #cbd5e1;
    text-align: center;
    font-size: 7.5pt;
    white-space: nowrap;
}
table.dias th:nth-child(1) { width: 60px; }
table.dias th:nth-child(2) { width: 70px; }
table.dias th:nth-child(3) { width: auto; }
table.dias th:nth-child(4) { width: 75px; }
table.dias th:nth-child(5) { width: 70px; }
table.dias th:nth-child(6),
table.dias th:nth-child(7),
table.dias th:nth-child(8) { width: 45px; }
table.dias th:nth-child(9) { width: 70px; }

table.dias td {
    padding: 3px 5px;
    border: 1px solid #e5e7eb;
    vertical-align: middle;
}
table.dias td.tc { text-align: center; }
table.dias tr.r-franco  td { background: #f8fafc; color: #9ca3af; }
table.dias tr.r-domingo td { background: #fff9f0; }
table.dias tr.r-feriado td { background: #fff1f2; color: #b91c1c; }
table.dias tr.r-ausente td { background: #fef2f2; }

/* ── Tabla de totales ── */
table.totales {
    width: 100%;
    border-collapse: collapse;
    font-size: 8pt;
    margin-top: 6px;
}
table.totales td {
    padding: 3px 8px;
    border: 1px solid #bfdbfe;
}
table.totales tr td:first-child {
    text-align: right;
    font-weight: 700;
    color: #1e3a5f;
    background: #e0f2fe;
    width: 70%;
}
table.totales tr td:last-child {
    text-align: center;
    font-weight: 700;
    color: #1e3a5f;
    background: #f0f9ff;
    width: 30%;
}
</style>
</head>
<body>

<button class="btn-imprimir" onclick="window.print()">🖨 Imprimir / Guardar PDF</button>
<div class="count-label">{{ count($empleados) }} empleados — {{ $mesNombre }}</div>

@foreach($empleados as $emp)
<div class="pagina">

    <div class="rep-header-empresa">CAS TECNOLOGIA Y SEGURIDAD SRL</div>
    <div class="rep-header-emp">
        {{ strtoupper($emp['legajo'] . ' — ' . $emp['apellido'] . ' ' . $emp['nombre']) }}
        &nbsp;|&nbsp; {{ strtoupper($mesNombre) }}
        @if($emp['sector']) &nbsp;|&nbsp; {{ strtoupper($emp['sector']) }} @endif
    </div>

    <table class="dias">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Día</th>
                <th>Objetivo</th>
                <th>Turno</th>
                <th>Estado</th>
                <th>Ingreso</th>
                <th>Egreso</th>
                <th>Horas</th>
                <th>Detalle</th>
            </tr>
        </thead>
        <tbody>
            @foreach($emp['dias'] as $dia)
            <tr class="{{ $dia['rowClass'] }}">
                <td>{{ $dia['fecha'] }}</td>
                <td>{{ $dia['diaNombre'] }}</td>
                <td>{{ $dia['objetivo'] }}</td>
                <td class="tc">{{ $dia['turno'] }}</td>
                <td class="tc">{{ $dia['estado'] }}</td>
                <td class="tc">{{ $dia['ingreso'] }}</td>
                <td class="tc">{{ $dia['egreso'] }}</td>
                <td class="tc">{{ $dia['horas'] }}</td>
                <td class="tc" style="font-size:7pt;color:#d97706">{{ $dia['detalle'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totales">
        <tr><td>Total de horas</td><td>{{ $emp['totales']['total'] }}</td></tr>
        <tr><td>Normales</td><td>{{ $emp['totales']['normales'] }}</td></tr>
        @if($emp['totales']['extra50'] !== '')<tr><td>Hs. Extra 50%</td><td>{{ $emp['totales']['extra50'] }}</td></tr>@endif
        @if($emp['totales']['feriado'] !== '')<tr><td>Feriado nacional</td><td>{{ $emp['totales']['feriado'] }}</td></tr>@endif
        <tr><td>Diurnas</td><td>{{ $emp['totales']['diurnas'] }}</td></tr>
        <tr><td>Nocturnas</td><td>{{ $emp['totales']['nocturnas'] }}</td></tr>
        @if(($emp['totales']['excedente200'] ?? '') !== '')
        <tr style="background:#fff1f2;">
            <td style="font-weight:700;color:#dc2626;">Extra +200hs</td>
            <td style="font-weight:700;color:#dc2626;">{{ $emp['totales']['excedente200'] }}</td>
        </tr>
        @endif
        @foreach($emp['totales']['ausencias'] ?? [] as $aus)
        <tr><td>{{ $aus['label'] }}</td><td>{{ $aus['horas'] }}</td></tr>
        @endforeach
    </table>

    @if(count($emp['ausencias_registros'] ?? []) > 0)
    <div style="margin-top:8px;">
        <div style="font-size:8pt;font-weight:700;color:#1e3a5f;border-bottom:1px solid #bfdbfe;padding-bottom:2px;margin-bottom:4px;">
            Ausencias y Licencias — {{ $mesNombre }} {{ $anio }}
            <span style="font-weight:400;color:#6b7280;margin-left:6px;">{{ count($emp['ausencias_registros']) }} registro(s)</span>
        </div>
        <table style="width:100%;border-collapse:collapse;font-size:7.5pt;">
            <thead>
                <tr style="background:#eff6ff;">
                    <th style="text-align:left;padding:2px 5px;border:1px solid #bfdbfe;">Tipo</th>
                    <th style="text-align:left;padding:2px 5px;border:1px solid #bfdbfe;">Desde</th>
                    <th style="text-align:left;padding:2px 5px;border:1px solid #bfdbfe;">Hasta</th>
                    <th style="text-align:center;padding:2px 5px;border:1px solid #bfdbfe;">Días</th>
                    <th style="text-align:left;padding:2px 5px;border:1px solid #bfdbfe;">Estado</th>
                    <th style="text-align:left;padding:2px 5px;border:1px solid #bfdbfe;">Motivo / Detalle</th>
                </tr>
            </thead>
            <tbody>
                @foreach($emp['ausencias_registros'] as $ar)
                <tr style="border-bottom:1px solid #e5e7eb;">
                    <td style="padding:2px 5px;border:1px solid #e5e7eb;">{{ $ar['label'] }}</td>
                    <td style="padding:2px 5px;border:1px solid #e5e7eb;white-space:nowrap;">{{ $ar['desde'] }}</td>
                    <td style="padding:2px 5px;border:1px solid #e5e7eb;white-space:nowrap;">{{ $ar['hasta'] }}</td>
                    <td style="padding:2px 5px;border:1px solid #e5e7eb;text-align:center;">{{ $ar['dias'] }}</td>
                    <td style="padding:2px 5px;border:1px solid #e5e7eb;">{{ $ar['estado'] }}</td>
                    <td style="padding:2px 5px;border:1px solid #e5e7eb;color:#374151;">{{ $ar['motivo'] ?: '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

</div>
@endforeach

</body>
</html>
