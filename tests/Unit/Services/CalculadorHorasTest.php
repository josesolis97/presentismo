<?php

namespace Tests\Unit\Services;

use App\Models\Fichada;
use App\Services\CalculadorHorasService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * Tests for CalculadorHorasService::calcularHoras() and ::calcularFranjas().
 *
 * No database interaction — Fichada instances are created in memory only.
 */
class CalculadorHorasTest extends TestCase
{
    // ──────────────────────────────────────────────────────────────────────────
    // calcularHoras()
    // ──────────────────────────────────────────────────────────────────────────

    /** Turno diurno estándar de 8 horas. */
    public function test_turno_diurno_8_horas(): void
    {
        $fichada = new Fichada();
        $fichada->hora_entrada = '08:00';
        $fichada->hora_salida  = '16:00';

        $this->assertEqualsWithDelta(8.0, CalculadorHorasService::calcularHoras($fichada), 0.01);
    }

    /** Turno nocturno que cruza la medianoche (22:00 → 06:00 = 8 h). */
    public function test_turno_nocturno_cruza_medianoche(): void
    {
        $fichada = new Fichada();
        $fichada->hora_entrada = '22:00';
        $fichada->hora_salida  = '06:00';

        $this->assertEqualsWithDelta(8.0, CalculadorHorasService::calcularHoras($fichada), 0.01);
    }

    /** Turno parcial de 9 horas 30 minutos (07:30 → 17:00 = 9.5 h). */
    public function test_turno_parcial_9_horas_30_minutos(): void
    {
        $fichada = new Fichada();
        $fichada->hora_entrada = '07:30';
        $fichada->hora_salida  = '17:00';

        $this->assertEqualsWithDelta(9.5, CalculadorHorasService::calcularHoras($fichada), 0.01);
    }

    /** Cuando hora_entrada es null debe retornar 0.0. */
    public function test_sin_hora_entrada_retorna_cero(): void
    {
        $fichada = new Fichada();
        $fichada->hora_entrada = null;
        $fichada->hora_salida  = '16:00';

        $this->assertSame(0.0, CalculadorHorasService::calcularHoras($fichada));
    }

    /** Cuando hora_salida es null debe retornar 0.0. */
    public function test_sin_hora_salida_retorna_cero(): void
    {
        $fichada = new Fichada();
        $fichada->hora_entrada = '08:00';
        $fichada->hora_salida  = null;

        $this->assertSame(0.0, CalculadorHorasService::calcularHoras($fichada));
    }

    /** Turno que arranca a las 20:00 y sale a las 04:00 del día siguiente (8 h). */
    public function test_turno_medianoche_cruza(): void
    {
        $fichada = new Fichada();
        $fichada->hora_entrada = '20:00';
        $fichada->hora_salida  = '04:00';

        $this->assertEqualsWithDelta(8.0, CalculadorHorasService::calcularHoras($fichada), 0.01);
    }

    /** Turno muy corto de 30 minutos (09:00 → 09:30 = 0.5 h). */
    public function test_turno_muy_corto_30_minutos(): void
    {
        $fichada = new Fichada();
        $fichada->hora_entrada = '09:00';
        $fichada->hora_salida  = '09:30';

        $this->assertEqualsWithDelta(0.5, CalculadorHorasService::calcularHoras($fichada), 0.01);
    }

    /** Turno de 12 horas completas (07:00 → 19:00). */
    public function test_turno_12_horas(): void
    {
        $fichada = new Fichada();
        $fichada->hora_entrada = '07:00';
        $fichada->hora_salida  = '19:00';

        $this->assertEqualsWithDelta(12.0, CalculadorHorasService::calcularHoras($fichada), 0.01);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // calcularFranjas()
    // ──────────────────────────────────────────────────────────────────────────

    /** Turno completamente diurno (08:00–16:00): 8 diurnas, 0 nocturnas. */
    public function test_turno_totalmente_diurno(): void
    {
        $resultado = CalculadorHorasService::calcularFranjas(
            Carbon::parse('08:00'),
            Carbon::parse('16:00')
        );

        $this->assertEqualsWithDelta(8.0, $resultado['diurnas'],   0.01);
        $this->assertEqualsWithDelta(0.0, $resultado['nocturnas'], 0.01);
        $this->assertEqualsWithDelta(8.0, $resultado['total'],     0.01);
    }

    /**
     * Turno completamente nocturno (22:00–06:00).
     * salida <= entrada → se agrega un día → 8 h nocturnas.
     */
    public function test_turno_totalmente_nocturno(): void
    {
        $resultado = CalculadorHorasService::calcularFranjas(
            Carbon::parse('22:00'),
            Carbon::parse('06:00')
        );

        $this->assertEqualsWithDelta(0.0, $resultado['diurnas'],   0.01);
        $this->assertEqualsWithDelta(8.0, $resultado['nocturnas'], 0.01);
        $this->assertEqualsWithDelta(8.0, $resultado['total'],     0.01);
    }

    /**
     * Turno mixto tarde-noche (18:00–02:00):
     *   18:00–21:00 = 3 h diurnas
     *   21:00–02:00 = 5 h nocturnas
     */
    public function test_turno_mixto_tarde_noche(): void
    {
        $resultado = CalculadorHorasService::calcularFranjas(
            Carbon::parse('18:00'),
            Carbon::parse('02:00')
        );

        $this->assertEqualsWithDelta(3.0, $resultado['diurnas'],   0.01);
        $this->assertEqualsWithDelta(5.0, $resultado['nocturnas'], 0.01);
        $this->assertEqualsWithDelta(8.0, $resultado['total'],     0.01);
    }

    /**
     * Límite inicio franja diurna (05:00–07:00):
     *   05:00–06:00 = 1 h nocturna
     *   06:00–07:00 = 1 h diurna
     */
    public function test_limite_inicio_franja_diurna(): void
    {
        $resultado = CalculadorHorasService::calcularFranjas(
            Carbon::parse('05:00'),
            Carbon::parse('07:00')
        );

        $this->assertEqualsWithDelta(1.0, $resultado['diurnas'],   0.01);
        $this->assertEqualsWithDelta(1.0, $resultado['nocturnas'], 0.01);
        $this->assertEqualsWithDelta(2.0, $resultado['total'],     0.01);
    }

    /**
     * Límite inicio franja nocturna (20:00–22:00):
     *   20:00–21:00 = 1 h diurna
     *   21:00–22:00 = 1 h nocturna
     */
    public function test_limite_inicio_franja_nocturna(): void
    {
        $resultado = CalculadorHorasService::calcularFranjas(
            Carbon::parse('20:00'),
            Carbon::parse('22:00')
        );

        $this->assertEqualsWithDelta(1.0, $resultado['diurnas'],   0.01);
        $this->assertEqualsWithDelta(1.0, $resultado['nocturnas'], 0.01);
        $this->assertEqualsWithDelta(2.0, $resultado['total'],     0.01);
    }

    /**
     * Cuando salida == entrada el servicio agrega un día completo (24 h).
     * El resultado total debe ser 24 h.
     */
    public function test_salida_igual_entrada_agrega_dia(): void
    {
        $mismo = Carbon::parse('08:00');

        $resultado = CalculadorHorasService::calcularFranjas(
            $mismo->copy(),
            $mismo->copy()
        );

        $this->assertEqualsWithDelta(24.0, $resultado['total'], 0.01);
        // diurnas + nocturnas deben sumar 24
        $this->assertEqualsWithDelta(
            $resultado['total'],
            $resultado['diurnas'] + $resultado['nocturnas'],
            0.01
        );
    }

    /** El campo total siempre es igual a diurnas + nocturnas. */
    public function test_total_es_suma_diurnas_nocturnas(): void
    {
        $casos = [
            ['06:00', '14:00'],
            ['14:00', '22:00'],
            ['21:00', '05:00'],
            ['00:00', '23:45'],
        ];

        foreach ($casos as [$entrada, $salida]) {
            $resultado = CalculadorHorasService::calcularFranjas(
                Carbon::parse($entrada),
                Carbon::parse($salida)
            );

            $this->assertEqualsWithDelta(
                $resultado['diurnas'] + $resultado['nocturnas'],
                $resultado['total'],
                0.01,
                "Total no coincide para turno {$entrada}–{$salida}"
            );
        }
    }

    /**
     * Turno nocturno completo 00:00–06:00:
     *   6 h todas nocturnas (00:00 < 06:00, hora 0..5 < 6).
     */
    public function test_turno_nocturno_completo_00_a_06(): void
    {
        $resultado = CalculadorHorasService::calcularFranjas(
            Carbon::parse('00:00'),
            Carbon::parse('06:00')
        );

        $this->assertEqualsWithDelta(0.0, $resultado['diurnas'],   0.01);
        $this->assertEqualsWithDelta(6.0, $resultado['nocturnas'], 0.01);
        $this->assertEqualsWithDelta(6.0, $resultado['total'],     0.01);
    }
}
