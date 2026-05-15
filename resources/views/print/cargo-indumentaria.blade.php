<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cargo de Indumentaria — {{ $empleado->apellido }}, {{ $empleado->nombre }}</title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: Arial, sans-serif; font-size: 10pt; color: #1a1a1a; background: #fff; }

@media screen {
    body { background: #e5e7eb; padding: 20px; }
    .pagina { background: #fff; width: 210mm; margin: 0 auto 20px; padding: 14mm; box-shadow: 0 2px 12px rgba(0,0,0,.15); }
    .btn-imprimir {
        position: fixed; top: 12px; right: 12px; z-index: 100;
        background: #1e3a5f; color: #fff; border: none; padding: 9px 20px;
        border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer;
        box-shadow: 0 2px 8px rgba(0,0,0,.2);
    }
    .btn-imprimir:hover { background: #1e40af; }
}

@media print {
    body { background: #fff; }
    .btn-imprimir { display: none; }
    .pagina { width: 100%; padding: 10mm; }
}

.header-empresa {
    text-align: center;
    font-size: 13pt;
    font-weight: 700;
    color: #fff;
    background: #1e3a5f;
    padding: 7px 10px;
    border-radius: 4px 4px 0 0;
}
.header-titulo {
    text-align: center;
    font-size: 11pt;
    font-weight: 700;
    color: #1f2937;
    background: #e0f2fe;
    padding: 5px 10px;
    border: 1px solid #bfdbfe;
    border-top: none;
    margin-bottom: 16px;
    border-radius: 0 0 4px 4px;
}

.datos-empleado {
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    padding: 10px 14px;
    margin-bottom: 16px;
    background: #f8fafc;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4px 20px;
    font-size: 9.5pt;
}
.datos-empleado .label { color: #6b7280; font-size: 8.5pt; }
.datos-empleado .valor { font-weight: 700; color: #1e3a5f; }

.fecha-emision {
    text-align: right;
    font-size: 8.5pt;
    color: #6b7280;
    margin-bottom: 10px;
}

table.cargo {
    width: 100%;
    border-collapse: collapse;
    font-size: 9pt;
    margin-bottom: 20px;
}
table.cargo th {
    background: #1e3a5f;
    color: #fff;
    font-weight: 700;
    padding: 6px 8px;
    border: 1px solid #1e3a5f;
    text-align: left;
    font-size: 8.5pt;
}
table.cargo td {
    padding: 5px 8px;
    border: 1px solid #e5e7eb;
    vertical-align: middle;
}
table.cargo tbody tr:nth-child(even) td { background: #f8fafc; }
table.cargo td.center { text-align: center; }
table.cargo td.vencido { color: #dc2626; font-weight: 700; }

.sin-pendientes {
    text-align: center;
    padding: 30px;
    color: #6b7280;
    font-style: italic;
    border: 1px dashed #cbd5e1;
    border-radius: 4px;
    margin-bottom: 20px;
}

.firmas {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 40px;
    margin-top: 40px;
}
.firma-bloque {
    text-align: center;
}
.firma-linea {
    border-top: 1.5px solid #374151;
    margin-bottom: 6px;
    margin-top: 50px;
}
.firma-label {
    font-size: 8.5pt;
    font-weight: 700;
    color: #374151;
}
.firma-sub {
    font-size: 8pt;
    color: #6b7280;
}

.nota-legal {
    margin-top: 20px;
    font-size: 7.5pt;
    color: #9ca3af;
    text-align: center;
    border-top: 1px solid #e5e7eb;
    padding-top: 8px;
}
</style>
</head>
<body>

<button class="btn-imprimir" onclick="window.print()">🖨 Imprimir / Guardar PDF</button>

<div class="pagina">

    <div class="header-empresa">CAS TECNOLOGIA Y SEGURIDAD SRL</div>
    <div class="header-titulo">CARGO DE INDUMENTARIA Y EQUIPAMIENTO</div>

    <div class="fecha-emision">Fecha de emisión: {{ now()->format('d/m/Y') }}</div>

    <div class="datos-empleado">
        <div>
            <div class="label">Apellido y Nombre</div>
            <div class="valor">{{ strtoupper($empleado->apellido) }}, {{ $empleado->nombre }}</div>
        </div>
        <div>
            <div class="label">Legajo</div>
            <div class="valor">{{ $empleado->legajo }}</div>
        </div>
        <div>
            <div class="label">DNI</div>
            <div class="valor">{{ $empleado->dni }}</div>
        </div>
        <div>
            <div class="label">Sección / Cargo</div>
            <div class="valor">{{ $empleado->sector?->nombre ?? '—' }} / {{ $empleado->cargo?->nombre ?? '—' }}</div>
        </div>
    </div>

    @if($entregas->isEmpty())
        <div class="sin-pendientes">
            El empleado no tiene artículos pendientes de devolución.
        </div>
    @else
        <table class="cargo">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Artículo</th>
                    <th>Categoría</th>
                    <th>Condición</th>
                    <th>Talla</th>
                    <th class="center">Cant.</th>
                    <th class="center">Fecha Entrega</th>
                    <th class="center">Devuelve</th>
                    <th class="center">Vto. Dev.</th>
                    <th>Observaciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach($entregas as $i => $entrega)
                @php
                    $vencida = $entrega->fecha_devolucion_esperada && $entrega->fecha_devolucion_esperada->isPast();
                @endphp
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td><strong>{{ $entrega->indumentaria->nombre }}</strong></td>
                    <td>{{ $entrega->indumentaria->categoria->getLabel() }}</td>
                    <td class="center">
                        @if($entrega->indumentaria->condicion->value === 'nuevo')
                            <span style="color:#16a34a;font-weight:700;">Nuevo</span>
                        @else
                            <span style="color:#d97706;font-weight:700;">Usado</span>
                        @endif
                    </td>
                    <td class="center">{{ $entrega->indumentaria->talla ?: '—' }}</td>
                    <td class="center">{{ $entrega->cantidad }}</td>
                    <td class="center">{{ $entrega->fecha_entrega->format('d/m/Y') }}</td>
                    <td class="center">{{ $entrega->con_devolucion ? 'SÍ' : 'NO' }}</td>
                    <td class="center {{ $vencida ? 'vencido' : '' }}">
                        {{ $entrega->fecha_devolucion_esperada ? $entrega->fecha_devolucion_esperada->format('d/m/Y') : '—' }}
                        {{ $vencida ? '⚠' : '' }}
                    </td>
                    <td>{{ $entrega->observaciones ?: '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="firmas">
        <div class="firma-bloque">
            <div class="firma-linea"></div>
            <div class="firma-label">{{ strtoupper($empleado->apellido) }}, {{ $empleado->nombre }}</div>
            <div class="firma-sub">Firma y aclaración del empleado</div>
        </div>
        <div class="firma-bloque">
            <div class="firma-linea"></div>
            <div class="firma-label">Responsable de RRHH</div>
            <div class="firma-sub">Firma, aclaración y sello</div>
        </div>
    </div>

    <div class="nota-legal">
        El firmante declara haber recibido los artículos detallados en el presente documento y se compromete a su devolución
        en las condiciones indicadas. Este documento tiene carácter de cargo y es válido como constancia de entrega.
    </div>

</div>

</body>
</html>
