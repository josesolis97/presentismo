<?php

namespace App\Services;

use App\Enums\EstadoFichada;
use App\Models\Fichada;
use App\Models\ReglaHoraExtra;
use Carbon\Carbon;

class CalculadorHorasService
{
    /**
     * Calcula las horas de una fichada aplicando las reglas del CCT.
     *
     * Si el turno cruza la medianoche, las horas se parten en dos tramos:
     *   - Tramo 1: desde hora_entrada hasta las 00:00 (tipo de día = fecha de la fichada)
     *   - Tramo 2: desde las 00:00 hasta hora_salida (tipo de día = fecha + 1 día)
     *
     * Esto permite que un turno 18:00→06:00 cuyo día siguiente sea feriado reciba
     * recargo solo por las horas realmente dentro del feriado (00:00–06:00).
     *
     * @return array{
     *   horas_trabajadas: float,
     *   horas_ordinarias: float,
     *   horas_extra_50: float,
     *   horas_extra_100: float,
     *   horas_feriado: float,
     *   tipo_dia: string,
     *   convenio_id: int|null,
     *   mensaje: string|null
     * }
     */
    public static function calcular(Fichada $fichada): array
    {
        $resultado = [
            'horas_trabajadas' => 0.0,
            'horas_ordinarias' => 0.0,
            'horas_extra_50'   => 0.0,
            'horas_extra_100'  => 0.0,
            'horas_feriado'    => 0.0,
            'tipo_dia'         => 'laboral',
            'convenio_id'      => null,
            'mensaje'          => null,
        ];

        // ── Horas trabajadas ──────────────────────────────────────────
        $horasTrabajadas = self::calcularHoras($fichada);
        $resultado['horas_trabajadas'] = $horasTrabajadas;

        if ($horasTrabajadas <= 0) {
            $resultado['mensaje'] = 'Sin horas registradas';
            return $resultado;
        }

        // ── Convenio efectivo ─────────────────────────────────────────
        $empleado = $fichada->empleado()->with(['convenio', 'objetivo.convenio'])->first();
        $convenio = $empleado->convenio ?? $empleado->objetivo?->convenio;

        if (! $convenio) {
            $resultado['mensaje']          = 'Sin convenio asignado al empleado ni al objetivo';
            $resultado['horas_ordinarias'] = $horasTrabajadas;
            return $resultado;
        }

        $resultado['convenio_id'] = $convenio->id;

        // ── Detectar si el turno cruza la medianoche ──────────────────
        $entrada = Carbon::parse($fichada->hora_entrada);
        $salida  = Carbon::parse($fichada->hora_salida);
        $estado  = $fichada->estado instanceof \BackedEnum
            ? $fichada->estado->value
            : $fichada->estado;

        $fechaActual = Carbon::parse(
            $fichada->fecha instanceof Carbon
                ? $fichada->fecha->toDateString()
                : (string) $fichada->fecha
        );

        if (! $salida->lessThan($entrada)) {
            // ── Turno dentro del mismo día ────────────────────────────
            $tipoDia = self::determinarTipoDia($fechaActual, $estado);
            $resultado['tipo_dia'] = $tipoDia;

            $parcial = self::aplicarReglas($horasTrabajadas, $convenio->id, $tipoDia, $convenio->nombre);
            $resultado['horas_ordinarias'] = $parcial['horas_ordinarias'];
            $resultado['horas_extra_50']   = $parcial['horas_extra_50'];
            $resultado['horas_extra_100']  = $parcial['horas_extra_100'];
            $resultado['horas_feriado']    = $tipoDia === 'feriado' ? $horasTrabajadas : 0.0;
            $resultado['mensaje']          = $parcial['mensaje'];
        } else {
            // ── Turno nocturno que cruza la medianoche ────────────────
            // Tramo 1: hora_entrada → 00:00 (pertenece a la fecha de la fichada)
            $minEntrada  = $entrada->hour * 60 + $entrada->minute;
            $horasTramo1 = round((1440 - $minEntrada) / 60, 2);

            // Tramo 2: 00:00 → hora_salida (pertenece al día siguiente)
            $minSalida   = $salida->hour * 60 + $salida->minute;
            $horasTramo2 = round($minSalida / 60, 2);

            $fechaSiguiente = $fechaActual->copy()->addDay();

            $tipoDia1 = self::determinarTipoDia($fechaActual,    $estado);
            $tipoDia2 = self::determinarTipoDia($fechaSiguiente, $estado);

            $resultado['tipo_dia'] = self::tipoPrioritario($tipoDia1, $tipoDia2);

            $parcial1 = self::aplicarReglas($horasTramo1, $convenio->id, $tipoDia1, $convenio->nombre);
            $parcial2 = self::aplicarReglas($horasTramo2, $convenio->id, $tipoDia2, $convenio->nombre);

            $resultado['horas_ordinarias'] = round($parcial1['horas_ordinarias'] + $parcial2['horas_ordinarias'], 2);
            $resultado['horas_extra_50']   = round($parcial1['horas_extra_50']   + $parcial2['horas_extra_50'],   2);
            $resultado['horas_extra_100']  = round($parcial1['horas_extra_100']  + $parcial2['horas_extra_100'],  2);
            $resultado['horas_feriado']    = ($tipoDia1 === 'feriado' ? $horasTramo1 : 0.0)
                                           + ($tipoDia2 === 'feriado' ? $horasTramo2 : 0.0);

            $mensajes = array_unique(array_filter([$parcial1['mensaje'], $parcial2['mensaje']]));
            if ($mensajes) {
                $resultado['mensaje'] = implode(' / ', $mensajes);
            }
        }

        return $resultado;
    }

    /**
     * Calcula horas trabajadas como float a partir de hora_entrada y hora_salida.
     */
    public static function calcularHoras(Fichada $fichada): float
    {
        if (! $fichada->hora_entrada || ! $fichada->hora_salida) {
            return 0.0;
        }

        $entrada = Carbon::parse($fichada->hora_entrada);
        $salida  = Carbon::parse($fichada->hora_salida);

        // Manejo de turno nocturno (salida al día siguiente)
        if ($salida->lessThan($entrada)) {
            $salida->addDay();
        }

        return round($entrada->diffInMinutes($salida) / 60, 2);
    }

    /**
     * Descompone un intervalo en horas diurnas (06:00–21:00) y nocturnas (21:00–06:00).
     * Maneja correctamente turnos nocturnos que cruzan la medianoche.
     *
     * @return array{diurnas: float, nocturnas: float, total: float}
     */
    public static function calcularFranjas(Carbon $entrada, Carbon $salida): array
    {
        // Normalizar: si salida <= entrada, es turno que cruza la medianoche
        if ($salida->lessThanOrEqualTo($entrada)) {
            $salida = $salida->copy()->addDay();
        }

        $diurnas   = 0.0;
        $nocturnas = 0.0;

        // Recorrer el intervalo en segmentos de 15 minutos
        $cursor = $entrada->copy();
        while ($cursor->lessThan($salida)) {
            $hora = (int) $cursor->format('H');

            // Franja diurna: 06:00 – 20:59 (6 <= hora < 21)
            if ($hora >= 6 && $hora < 21) {
                $diurnas += 0.25;
            } else {
                $nocturnas += 0.25;
            }

            $cursor->addMinutes(15);
        }

        $diurnas   = round($diurnas, 2);
        $nocturnas = round($nocturnas, 2);

        return [
            'diurnas'   => $diurnas,
            'nocturnas' => $nocturnas,
            'total'     => round($diurnas + $nocturnas, 2),
        ];
    }

    /**
     * Determina el tipo de día para la aplicación de reglas CCT.
     */
    private static function determinarTipoDia(mixed $fecha, string $estadoValor): string
    {
        $carbon = $fecha instanceof Carbon ? $fecha : Carbon::parse($fecha);

        // Franco trabajado → tipo especial independiente del día
        if ($estadoValor === EstadoFichada::FrancoTrab->value) {
            return 'franco_trabajado';
        }

        // Feriado (incluso si cae en domingo/sábado)
        if (FeriadoService::esFeriado($carbon)) {
            return 'feriado';
        }

        return match ($carbon->dayOfWeek) {
            Carbon::SUNDAY   => 'domingo',
            Carbon::SATURDAY => 'sabado',
            default          => 'laboral',
        };
    }

    /**
     * Aplica las reglas CCT de un convenio a un bloque de horas de un tipo de día.
     *
     * @return array{horas_ordinarias: float, horas_extra_50: float, horas_extra_100: float, mensaje: string|null}
     */
    private static function aplicarReglas(
        float  $horas,
        int    $convenioId,
        string $tipoDia,
        string $convenioNombre = ''
    ): array {
        $parcial = [
            'horas_ordinarias' => 0.0,
            'horas_extra_50'   => 0.0,
            'horas_extra_100'  => 0.0,
            'mensaje'          => null,
        ];

        if ($horas <= 0) {
            return $parcial;
        }

        $reglas = ReglaHoraExtra::where('convenio_id', $convenioId)
            ->where('activo', true)
            ->where('tipo_dia', $tipoDia)
            ->orderBy('orden')
            ->get();

        if ($reglas->isEmpty()) {
            $parcial['horas_ordinarias'] = $horas;
            $parcial['mensaje']          = "Sin reglas configuradas para tipo_dia={$tipoDia} en convenio {$convenioNombre}";
            return $parcial;
        }

        $horasRestantes = $horas;

        foreach ($reglas as $regla) {
            if ($horasRestantes <= 0) break;

            // Si el umbral = 0 → la regla se aplica desde la primera hora
            // Si el umbral > 0 → la regla aplica SOLO a las horas que exceden el umbral
            if ($regla->horas_umbral <= 0) {
                $horasRegla = $horasRestantes;
            } else {
                if ($regla->porcentaje_recargo == 0) {
                    // Franja ordinaria
                    $horasRegla = min($horasRestantes, $regla->horas_umbral);
                } else {
                    // Franja extra: horas que exceden el umbral
                    $horasRegla = max(0, $horasRestantes - $regla->horas_umbral);
                    if ($horasRegla <= 0) continue;
                }
            }

            if ($regla->porcentaje_recargo == 0) {
                $parcial['horas_ordinarias'] += $horasRegla;
            } elseif ($regla->porcentaje_recargo <= 50) {
                $parcial['horas_extra_50']   += $horasRegla;
            } else {
                $parcial['horas_extra_100']  += $horasRegla;
            }

            // Solo descontar de restantes en reglas tipo "toda la jornada"
            if ($regla->horas_umbral <= 0) {
                $horasRestantes -= $horasRegla;
            }
        }

        return $parcial;
    }

    /**
     * Retorna el tipo de día con mayor prioridad de pago entre dos.
     * feriado > franco_trabajado > domingo > sabado > laboral
     */
    private static function tipoPrioritario(string $tipo1, string $tipo2): string
    {
        $prioridad = [
            'feriado'          => 5,
            'franco_trabajado' => 4,
            'domingo'          => 3,
            'sabado'           => 2,
            'laboral'          => 1,
        ];

        $p1 = $prioridad[$tipo1] ?? 0;
        $p2 = $prioridad[$tipo2] ?? 0;

        return $p1 >= $p2 ? $tipo1 : $tipo2;
    }
}
