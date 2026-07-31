<?php

use App\Enums\EstadoEntregaIndumentaria;
use App\Enums\EstadoFichada;
use App\Models\Ausencia;
use App\Models\CierreMensual;
use App\Models\Empleado;
use App\Models\EntregaIndumentaria;
use App\Models\Fichada;
use App\Models\Objetivo;
use App\Models\ProgramacionTurno;
use App\Services\CalculadorHorasService;
use App\Services\FeriadoService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin');
});

Route::get('/admin/imprimir-empleados/{anio}/{mes}', function (int $anio, int $mes) {

    $meses = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio',
              'Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    $diasNombres = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];

    $estadoLabels = [
        'normal'         => 'Presente',    'extra'          => 'Presente',
        'feriado'        => 'Feriado',     'franco_trab'    => 'Franco Trab.',
        'aca'            => 'ACA',         'asa'            => 'ASA',
        'suspension'     => 'Suspensión',  'enfermo'        => 'Enfermedad',
        'accidente'      => 'Accidente',   'art'            => 'ART',
        'vacaciones'     => 'Vacaciones',  'lic_sin_goce'   => 'Lic. s/goce',
        'licencia'       => 'Licencia',    'upsra_diurna'   => 'Presente',
        'upsra_nocturna' => 'Presente',
    ];

    $desde = Carbon::create($anio, $mes, 1)->toDateString();
    $hasta = Carbon::create($anio, $mes, 1)->endOfMonth()->toDateString();
    $totalDias = Carbon::create($anio, $mes, 1)->daysInMonth;
    $mesNombre = ($meses[$mes] ?? '') . ' ' . $anio;

    $empModels = Empleado::where('activo', true)
        ->with(['sector', 'turno'])
        ->orderByRaw('legajo::integer ASC')
        ->get();

    $objetivos = Objetivo::all()->keyBy('id');

    $fichadasPorEmp = Fichada::whereIn('empleado_id', $empModels->pluck('id'))
        ->whereBetween('fecha', [$desde, $hasta])
        ->where('estado_registro', 'activo')
        ->get()->groupBy('empleado_id')
        ->map(fn($g) => $g->keyBy(fn($f) => substr((string)$f->fecha, 0, 10)));

    $progsPorEmp = ProgramacionTurno::whereIn('empleado_id', $empModels->pluck('id'))
        ->whereBetween('fecha', [$desde, $hasta])
        ->where('estado', '!=', 'cancelado')
        ->with('turno')->get()->groupBy('empleado_id')
        ->map(fn($g) => $g->keyBy(fn($p) => substr((string)$p->fecha, 0, 10)));

    $ausenciasPorEmp = Ausencia::whereIn('empleado_id', $empModels->pluck('id'))
        ->where('fecha_inicio', '<=', $hasta)->where('fecha_fin', '>=', $desde)
        ->where('estado', '!=', 'rechazado')
        ->get()->groupBy('empleado_id');

    $empleados = [];

    foreach ($empModels as $emp) {
        $objetivo = $emp->objetivoId ? $objetivos->get($emp->objetivoId) : null;
        $objetivoLabel = $objetivo
            ? trim(($objetivo->codigoObjetivo ? $objetivo->codigoObjetivo . ' ' : '') . $objetivo->nombre)
            : ($emp->sector?->nombre ?? '');

        $fichadas   = $fichadasPorEmp->get($emp->id, collect());
        $progs      = $progsPorEmp->get($emp->id, collect());
        $ausencias  = $ausenciasPorEmp->get($emp->id, collect());

        // Expandir ausencias a días — todos los días calendario del período dentro del mes
        $ausenciasDias = [];
        foreach ($ausencias as $aus) {
            $c   = Carbon::parse($aus->fecha_inicio);
            $fin = Carbon::parse($aus->fecha_fin);
            while ($c->lessThanOrEqualTo($fin)) {
                $ds = $c->toDateString();
                if ($ds >= $desde && $ds <= $hasta) {
                    $ausenciasDias[$ds] = $aus;
                }
                $c->addDay();
            }
        }

        $horasTrab = 0.0; $horasNorm = 0.0; $horasExt50 = 0.0; $horasExt100 = 0.0;
        $horasFer  = 0.0; $horasDiur = 0.0; $horasNoct  = 0.0;
        $ausenciasHoras = []; // keyed by tipo

        $dias = [];
        for ($d = 1; $d <= $totalDias; $d++) {
            $fecha    = Carbon::create($anio, $mes, $d);
            $fechaS   = $fecha->toDateString();
            $esDomingo = $fecha->dayOfWeek === Carbon::SUNDAY;
            $esFeriado = FeriadoService::esFeriado($fecha);

            $prog    = $progs->get($fechaS);
            $fichada = $fichadas->get($fechaS);
            $turno   = $prog?->turno;

            // Objetivo del día desde la programación, con fallback al del empleado
            $progObj    = $prog?->objetivo_id ? $objetivos->get($prog->objetivo_id) : null;
            $diaObjetivo = $progObj
                ? trim(($progObj->codigoObjetivo ? $progObj->codigoObjetivo . ' ' : '') . $progObj->nombre)
                : $objetivoLabel;

            $heEfectiva  = $prog ? ($prog->hora_entrada_custom ?? $turno?->hora_entrada) : $turno?->hora_entrada;
            $hsEfectiva  = $prog ? ($prog->hora_salida_custom  ?? $turno?->hora_salida)  : $turno?->hora_salida;
            $turnoLabel  = ($heEfectiva && $hsEfectiva) ? substr($heEfectiva, 0, 5) . ' ' . substr($hsEfectiva, 0, 5) : '';
            $estadoLabel = 'Franco';
            $ingreso = $egreso = $horasLabel = $detalle = '';
            $rowClass = $turno ? '' : 'r-franco';

            if (isset($ausenciasDias[$fechaS])) {
                // Ausencia takes priority over fichada
                $aus = $ausenciasDias[$fechaS];
                $tipoLabel = Ausencia::tipos()[$aus->tipo] ?? ucfirst(str_replace('_', ' ', $aus->tipo));
                $estadoLabel = $tipoLabel;
                $rowClass = 'r-ausente';

                // Calculate absence hours: prog turno → base turno (vacaciones only) → skip
                $esVacaciones = ($aus->tipo === 'vacaciones');
                $turnoCalc = null;
                if ($turno && $turno->hora_entrada && $turno->hora_salida) {
                    $turnoCalc = $turno;
                } elseif ($emp->turno && $emp->turno->hora_entrada && $emp->turno->hora_salida) {
                    $sinProgTurno = ! ($turno);
                    if ($sinProgTurno || $esVacaciones) {
                        $turnoCalc = $emp->turno;
                    }
                }
                if ($turnoCalc) {
                    $heAus = $prog?->hora_entrada_custom ?? $turnoCalc->hora_entrada;
                    $hsAus = $prog?->hora_salida_custom  ?? $turnoCalc->hora_salida;
                    $entDt = Carbon::parse($fechaS . ' ' . $heAus);
                    $salDt = Carbon::parse($fechaS . ' ' . $hsAus);
                    if ($salDt->lessThanOrEqualTo($entDt)) $salDt->addDay();
                    $fr = CalculadorHorasService::calcularFranjas($entDt, $salDt);
                    $tipo = $aus->tipo ?? 'otro';
                    $ausenciasHoras[$tipo] = ($ausenciasHoras[$tipo] ?? 0.0) + ($fr['total'] ?? 0.0);
                }
            } elseif ($fichada) {
                $estadoRaw   = $fichada->estado instanceof \BackedEnum ? $fichada->estado->value : (string)$fichada->estado;
                $estadoLabel = $estadoLabels[$estadoRaw] ?? ucfirst($estadoRaw);
                $esPresencia = $fichada->estado instanceof \BackedEnum
                    ? $fichada->estado->esPresencia()
                    : (EstadoFichada::tryFrom($estadoRaw)?->esPresencia() ?? false);

                if ($esPresencia && $fichada->hora_entrada && $fichada->hora_salida) {
                    $ingreso = substr($fichada->hora_entrada, 0, 5);
                    $egreso  = substr($fichada->hora_salida, 0, 5);

                    $calc = CalculadorHorasService::calcular($fichada);
                    $hs   = $calc['horas_trabajadas'] ?? 0;

                    $entDt = Carbon::parse($fechaS . ' ' . $fichada->hora_entrada);
                    $salDt = Carbon::parse($fechaS . ' ' . $fichada->hora_salida);
                    if ($salDt->lessThanOrEqualTo($entDt)) $salDt->addDay();
                    $franjas = CalculadorHorasService::calcularFranjas($entDt, $salDt);

                    $totalMin = (int)round($hs * 60);
                    $horasLabel = sprintf('%d:%02d', intdiv($totalMin, 60), $totalMin % 60);

                    $horasTrab   += $hs;
                    $horasNorm   += $calc['horas_ordinarias'];
                    $horasExt50  += $calc['horas_extra_50'];
                    $horasExt100 += $calc['horas_extra_100'];
                    $horasFer    += $calc['horas_feriado'] ?? 0;
                    $horasDiur   += $franjas['diurnas'];
                    $horasNoct   += $franjas['nocturnas'];

                    if (($fichada->minutos_tardanza ?? 0) > 0) {
                        $detalle = 'Tard. ' . $fichada->minutos_tardanza . 'min';
                    }
                    $rowClass = $esFeriado ? 'r-feriado' : ($esDomingo ? 'r-domingo' : '');

                } else {
                    $rowClass = 'r-ausente';
                }
            } elseif ($prog) {
                $estadoLabel = 'Sin fichar';
                $rowClass = '';
            } elseif ($esFeriado) {
                $rowClass = 'r-feriado';
            } elseif ($esDomingo) {
                $rowClass = 'r-domingo';
            }

            if ($prog?->observacion) {
                $detalle = $prog->observacion . ($detalle !== '' ? ' | ' . $detalle : '');
            }

            $dias[] = [
                'fecha'    => $fecha->format('d/m/Y'),
                'diaNombre'=> $diasNombres[$fecha->dayOfWeek],
                'objetivo' => $diaObjetivo,
                'turno'    => $turnoLabel,
                'estado'   => $estadoLabel,
                'ingreso'  => $ingreso,
                'egreso'   => $egreso,
                'horas'    => $horasLabel,
                'detalle'  => $detalle,
                'rowClass' => $rowClass,
            ];
        }

        $fmt = function (float $h): string {
            if ($h <= 0) return '';
            $m = (int)round($h * 60);
            return sprintf('%d:%02d', intdiv($m, 60), $m % 60);
        };

        // Omitir empleados sin ningún dato en el mes
        if ($fichadas->isEmpty() && $progs->isEmpty() && $ausencias->isEmpty()) continue;

        $ausenciasDetalle = [];
        $tiposLabels = Ausencia::tipos();
        foreach ($ausenciasHoras as $tipo => $hs) {
            if ($hs <= 0) continue;
            $ausenciasDetalle[] = [
                'label' => $tiposLabels[$tipo] ?? ucfirst(str_replace('_', ' ', $tipo)),
                'horas' => $fmt($hs),
            ];
        }

        $ausenciasRegistros = $ausencias->map(function ($a) use ($tiposLabels) {
            $dias = $a->fecha_inicio && $a->fecha_fin
                ? ((int)$a->fecha_inicio->diffInDays($a->fecha_fin) + 1)
                : null;
            return [
                'label'  => $tiposLabels[$a->tipo] ?? ucfirst(str_replace('_', ' ', $a->tipo)),
                'desde'  => Carbon::parse($a->fecha_inicio)->locale('es')->isoFormat('ddd. DD/MM/YYYY'),
                'hasta'  => Carbon::parse($a->fecha_fin)->locale('es')->isoFormat('ddd. DD/MM/YYYY'),
                'dias'   => $dias ? $dias . ' d' : '—',
                'estado' => Ausencia::estados()[$a->estado] ?? ucfirst($a->estado),
                'motivo' => $a->motivo ?? '',
            ];
        })->values()->toArray();

        $empleados[] = [
            'legajo'  => $emp->legajo,
            'apellido'=> $emp->apellido,
            'nombre'  => $emp->nombre,
            'sector'  => $emp->sector?->nombre ?? '',
            'dias'    => $dias,
            'totales' => [
                'total'      => $fmt($horasTrab),
                'normales'   => $fmt($horasNorm),
                'extra50'    => $fmt($horasExt50),
                'extra100'   => $fmt($horasExt100),
                'feriado'    => $fmt($horasFer),
                'diurnas'    => $fmt($horasDiur),
                'nocturnas'  => $fmt($horasNoct),
                'excedente200' => $fmt(max(0.0, $horasTrab - 200.0)),
                'ausencias'  => $ausenciasDetalle,
            ],
            'ausencias_registros' => $ausenciasRegistros,
        ];
    }

    return view('print.reporte-empleados', compact('empleados', 'mesNombre', 'anio', 'mes'));

})->middleware(['web', \Filament\Http\Middleware\Authenticate::class]);

Route::get('/admin/cargo-indumentaria/{empleado}', function (int $empleado) {
    $emp = Empleado::with(['sector', 'cargo'])->findOrFail($empleado);

    $entregas = EntregaIndumentaria::with(['indumentaria'])
        ->where('empleado_id', $empleado)
        ->where('estado', EstadoEntregaIndumentaria::PendienteDevolucion->value)
        ->orderBy('fecha_entrega')
        ->get();

    return view('print.cargo-indumentaria', compact('emp', 'entregas'))
        ->with('empleado', $emp);
})->middleware(['web', \Filament\Http\Middleware\Authenticate::class])
  ->name('indumentaria.cargo');
