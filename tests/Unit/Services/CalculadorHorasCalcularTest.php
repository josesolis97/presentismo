<?php

namespace Tests\Unit\Services;

use App\Enums\EstadoFichada;
use App\Models\Fichada;
use App\Services\CalculadorHorasService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

/**
 * Tests for CalculadorHorasService::calcular().
 *
 * Extends Laravel's TestCase so that Eloquent, facades, and the app container
 * are available — without this, setting attributes on Fichada partial mocks
 * would fail because Eloquent's cast system needs a connection resolver.
 *
 * IMPORTANT: This TestCase does NOT use RefreshDatabase or any migration.
 * The DB_CONNECTION=sqlite config in phpunit.xml requires pdo_sqlite, which is
 * not available in this environment. We avoid all DB connections by:
 *   1. Using Mockery overload mocks for ReglaHoraExtra (subprocess tests)
 *   2. Using Mockery alias mocks for FeriadoService (subprocess tests)
 *   3. Pre-seeding Cache for FeriadoService in non-subprocess tests
 *   4. Never executing any Schema or DB queries
 *
 * Tests that reach ReglaHoraExtra::where() use #[RunInSeparateProcess] so
 * Mockery's 'overload:' intercepts the class before it is loaded.
 * The 'overload:' mock is set up at the START of the test method, before any
 * runtime code references App\Models\ReglaHoraExtra — parent::setUp() has
 * already confirmed to NOT trigger its autoloading.
 */
class CalculadorHorasCalcularTest extends TestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
        Mockery::close();
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Build a mock Fichada with stubbed attribute access and empleado() chain.
     *
     * Fichada::empleado() is declared as returning BelongsTo, so we mock
     * BelongsTo directly — Mockery generates a class that extends BelongsTo,
     * satisfying PHP's return-type check at runtime.
     */
    private function makeMockFichada(
        string $horaEntrada,
        string $horaSalida,
        Carbon $fecha,
        EstadoFichada $estado,
        ?object $convenio
    ): MockInterface {
        $mockEmpleado           = Mockery::mock();
        $mockEmpleado->convenio = $convenio;
        $mockEmpleado->objetivo = null;

        /** @var BelongsTo&MockInterface $mockRelation */
        $mockRelation = Mockery::mock(BelongsTo::class);
        $mockRelation->shouldReceive('with')
            ->with(['convenio', 'objetivo.convenio'])
            ->andReturnSelf();
        $mockRelation->shouldReceive('first')
            ->andReturn($mockEmpleado);

        /** @var Fichada&MockInterface $fichada */
        $fichada = Mockery::mock(Fichada::class)->makePartial();
        $fichada->shouldReceive('getAttribute')->with('hora_entrada')->andReturn($horaEntrada);
        $fichada->shouldReceive('getAttribute')->with('hora_salida')->andReturn($horaSalida);
        $fichada->shouldReceive('getAttribute')->with('fecha')->andReturn($fecha);
        $fichada->shouldReceive('getAttribute')->with('estado')->andReturn($estado);
        $fichada->shouldReceive('empleado')->andReturn($mockRelation);

        return $fichada;
    }

    /**
     * Build a minimal Convenio stub (stdClass).
     * The service only reads ->id and ->nombre from the convenio object.
     */
    private function makeConvenio(int $id = 1, string $nombre = 'CCT Test'): object
    {
        $c         = new \stdClass();
        $c->id     = $id;
        $c->nombre = $nombre;

        return $c;
    }

    /**
     * Stub ReglaHoraExtra static query chain to return the given collection.
     *
     * Uses Mockery's 'overload:' prefix which hijacks ALL new instances AND
     * static calls on the named class in the current PHP process.
     * Only effective when App\Models\ReglaHoraExtra has NOT yet been loaded,
     * which is guaranteed in #[RunInSeparateProcess] tests where this method
     * is the FIRST thing called in the test body.
     */
    private function mockReglaHoraExtraQuery(Collection $reglas): void
    {
        /** @var \App\Models\ReglaHoraExtra&MockInterface $mock */
        $mock = Mockery::mock('overload:App\Models\ReglaHoraExtra');
        $mock->shouldReceive('where')->andReturnSelf();
        $mock->shouldReceive('orderBy')->andReturnSelf();
        $mock->shouldReceive('get')->andReturn($reglas);
    }

    /**
     * Build an in-memory ReglaHoraExtra-compatible object for use in collections.
     * In subprocess tests the 'overload:' mock replaces the real class.
     * The algorithm reads ->horas_umbral, ->porcentaje_recargo — both are present here.
     */
    private function makeRegla(
        float $horasUmbral,
        float $porcentajeRecargo,
        int $orden
    ): object {
        $r                     = new \stdClass();
        $r->horas_umbral       = $horasUmbral;
        $r->porcentaje_recargo = $porcentajeRecargo;
        $r->orden              = $orden;

        return $r;
    }

    /**
     * Stub FeriadoService::esFeriado() to return false.
     * Used alongside Cache::put() for belt-and-suspenders in non-subprocess tests.
     */
    private function mockFeriadoServiceNotHoliday(): void
    {
        $mock = Mockery::mock('alias:App\Services\FeriadoService');
        $mock->shouldReceive('esFeriado')->andReturn(false);
    }

    /**
     * Pre-seed the Cache so FeriadoService::esFeriado($fecha) returns false
     * in the current process (where Cache facade is available via Tests\TestCase).
     */
    private function seedFeriadoCache(Carbon $fecha): void
    {
        Cache::put("feriado_{$fecha->toDateString()}", false);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Tests that do NOT reach ReglaHoraExtra (no separate process needed)
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * When hora_entrada is null, calcular() returns 0 horas and the
     * 'Sin horas registradas' message without ever touching the DB.
     */
    public function test_sin_horas_retorna_mensaje_sin_horas(): void
    {
        /** @var Fichada&MockInterface $fichada */
        $fichada = Mockery::mock(Fichada::class)->makePartial();
        $fichada->shouldReceive('getAttribute')->with('hora_entrada')->andReturn(null);
        $fichada->shouldReceive('getAttribute')->with('hora_salida')->andReturn('16:00');

        $resultado = CalculadorHorasService::calcular($fichada);

        $this->assertSame(0.0,                     $resultado['horas_trabajadas']);
        $this->assertSame('Sin horas registradas',  $resultado['mensaje']);
        $this->assertSame(0.0,                     $resultado['horas_ordinarias']);
        $this->assertSame(0.0,                     $resultado['horas_extra_50']);
        $this->assertSame(0.0,                     $resultado['horas_extra_100']);
    }

    /**
     * When the employee has no convenio and no objetivo->convenio, all worked
     * hours go to horas_ordinarias and a descriptive message is returned.
     * ReglaHoraExtra is never queried (early return after convenio check).
     */
    public function test_sin_convenio_retorna_horas_ordinarias(): void
    {
        $fecha = Carbon::parse('2026-03-11'); // Wednesday

        $fichada = $this->makeMockFichada(
            horaEntrada: '08:00',
            horaSalida:  '16:00',
            fecha:       $fecha,
            estado:      EstadoFichada::Normal,
            convenio:    null,
        );

        $resultado = CalculadorHorasService::calcular($fichada);

        $this->assertEqualsWithDelta(8.0, $resultado['horas_trabajadas'], 0.01);
        $this->assertEqualsWithDelta(8.0, $resultado['horas_ordinarias'], 0.01);
        $this->assertEqualsWithDelta(0.0, $resultado['horas_extra_50'],   0.01);
        $this->assertEqualsWithDelta(0.0, $resultado['horas_extra_100'],  0.01);
        $this->assertSame(
            'Sin convenio asignado al empleado ni al objetivo',
            $resultado['mensaje']
        );
        $this->assertNull($resultado['convenio_id']);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Tests that reach ReglaHoraExtra — run in isolated processes
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * When a convenio exists but no rules are configured for the tipo_dia,
     * all worked hours go to horas_ordinarias and an explanatory message is set.
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_sin_reglas_retorna_horas_ordinarias_con_mensaje(): void
    {
        // Overload mocks MUST come before any runtime reference to these classes.
        // parent::setUp() (called before this method) does NOT load ReglaHoraExtra.
        $this->mockReglaHoraExtraQuery(collect([]));
        $this->mockFeriadoServiceNotHoliday();

        $fecha    = Carbon::parse('2026-03-11');
        $convenio = $this->makeConvenio(id: 7, nombre: 'CCT Vacio');

        $fichada = $this->makeMockFichada(
            horaEntrada: '08:00',
            horaSalida:  '16:00',
            fecha:       $fecha,
            estado:      EstadoFichada::Normal,
            convenio:    $convenio,
        );

        $resultado = CalculadorHorasService::calcular($fichada);

        $this->assertEqualsWithDelta(8.0, $resultado['horas_trabajadas'], 0.01);
        $this->assertEqualsWithDelta(8.0, $resultado['horas_ordinarias'], 0.01);
        $this->assertEqualsWithDelta(0.0, $resultado['horas_extra_50'],   0.01);
        $this->assertEqualsWithDelta(0.0, $resultado['horas_extra_100'],  0.01);
        $this->assertStringContainsString('Sin reglas configuradas', $resultado['mensaje']);
        $this->assertSame(7, $resultado['convenio_id']);
    }

    /**
     * Jornada laboral exacta de 8 h con reglas UPSRA:
     *   regla 1: umbral=8 h, recargo=0%  → ordinarias hasta 8 h
     *   regla 2: umbral=8 h, recargo=50% → excedente sobre 8 h
     *
     * Con exactamente 8 h trabajadas → 8 h ordinarias, 0 extras.
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_jornada_laboral_8h_reglas_upsra(): void
    {
        $this->mockReglaHoraExtraQuery(collect([
            $this->makeRegla(horasUmbral: 8.0, porcentajeRecargo: 0.0,  orden: 1),
            $this->makeRegla(horasUmbral: 8.0, porcentajeRecargo: 50.0, orden: 2),
        ]));
        $this->mockFeriadoServiceNotHoliday();

        $fecha    = Carbon::parse('2026-03-11'); // Wednesday
        $convenio = $this->makeConvenio();

        $fichada = $this->makeMockFichada(
            horaEntrada: '08:00',
            horaSalida:  '16:00',
            fecha:       $fecha,
            estado:      EstadoFichada::Normal,
            convenio:    $convenio,
        );

        $resultado = CalculadorHorasService::calcular($fichada);

        $this->assertEqualsWithDelta(8.0, $resultado['horas_trabajadas'], 0.01);
        $this->assertEqualsWithDelta(8.0, $resultado['horas_ordinarias'], 0.01);
        $this->assertEqualsWithDelta(0.0, $resultado['horas_extra_50'],   0.01);
        $this->assertEqualsWithDelta(0.0, $resultado['horas_extra_100'],  0.01);
        $this->assertSame('laboral', $resultado['tipo_dia']);
        $this->assertNull($resultado['mensaje']);
    }

    /**
     * Jornada de 10 h con reglas umbral=8@0% y umbral=8@50%:
     *   horas_ordinarias = min(10, 8) = 8
     *   horas_extra_50   = max(0, 10−8) = 2
     *   horas_extra_100  = 0
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_jornada_laboral_10h_con_extras_50(): void
    {
        $this->mockReglaHoraExtraQuery(collect([
            $this->makeRegla(horasUmbral: 8.0, porcentajeRecargo: 0.0,  orden: 1),
            $this->makeRegla(horasUmbral: 8.0, porcentajeRecargo: 50.0, orden: 2),
        ]));
        $this->mockFeriadoServiceNotHoliday();

        $fecha    = Carbon::parse('2026-03-11');
        $convenio = $this->makeConvenio();

        $fichada = $this->makeMockFichada(
            horaEntrada: '07:00',
            horaSalida:  '17:00',
            fecha:       $fecha,
            estado:      EstadoFichada::Normal,
            convenio:    $convenio,
        );

        $resultado = CalculadorHorasService::calcular($fichada);

        $this->assertEqualsWithDelta(10.0, $resultado['horas_trabajadas'], 0.01);
        $this->assertEqualsWithDelta(8.0,  $resultado['horas_ordinarias'], 0.01);
        $this->assertEqualsWithDelta(2.0,  $resultado['horas_extra_50'],   0.01);
        $this->assertEqualsWithDelta(0.0,  $resultado['horas_extra_100'],  0.01);
    }

    /**
     * Jornada de 12 h con reglas umbral=8@0%, umbral=8@50%, umbral=10@100%:
     *   horas_ordinarias = min(12, 8)    = 8
     *   horas_extra_50   = max(0, 12−8)  = 4
     *   horas_extra_100  = max(0, 12−10) = 2
     *
     * The algorithm does NOT decrement horasRestantes for threshold-based rules;
     * each rule independently calculates its tranche.
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_jornada_laboral_12h_con_extras_50_y_100(): void
    {
        $this->mockReglaHoraExtraQuery(collect([
            $this->makeRegla(horasUmbral: 8.0,  porcentajeRecargo: 0.0,   orden: 1),
            $this->makeRegla(horasUmbral: 8.0,  porcentajeRecargo: 50.0,  orden: 2),
            $this->makeRegla(horasUmbral: 10.0, porcentajeRecargo: 100.0, orden: 3),
        ]));
        $this->mockFeriadoServiceNotHoliday();

        $fecha    = Carbon::parse('2026-03-11');
        $convenio = $this->makeConvenio();

        $fichada = $this->makeMockFichada(
            horaEntrada: '07:00',
            horaSalida:  '19:00',
            fecha:       $fecha,
            estado:      EstadoFichada::Normal,
            convenio:    $convenio,
        );

        $resultado = CalculadorHorasService::calcular($fichada);

        $this->assertEqualsWithDelta(12.0, $resultado['horas_trabajadas'], 0.01);
        $this->assertEqualsWithDelta(8.0,  $resultado['horas_ordinarias'], 0.01);
        $this->assertEqualsWithDelta(4.0,  $resultado['horas_extra_50'],   0.01);
        $this->assertEqualsWithDelta(2.0,  $resultado['horas_extra_100'],  0.01);
    }

    /**
     * En domingo con una única regla umbral=0 / recargo=100%, todas las horas
     * van a horas_extra_100 y tipo_dia debe ser 'domingo'.
     *
     * horas_umbral=0 means "applies from the very first hour"
     * (the $horasRegla = $horasRestantes branch in the algorithm).
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_domingo_todas_horas_extra_100(): void
    {
        $this->mockReglaHoraExtraQuery(collect([
            $this->makeRegla(horasUmbral: 0.0, porcentajeRecargo: 100.0, orden: 1),
        ]));
        $this->mockFeriadoServiceNotHoliday();

        $fecha    = Carbon::parse('2026-03-08'); // Sunday
        $convenio = $this->makeConvenio();

        $fichada = $this->makeMockFichada(
            horaEntrada: '08:00',
            horaSalida:  '16:00',
            fecha:       $fecha,
            estado:      EstadoFichada::Normal,
            convenio:    $convenio,
        );

        $resultado = CalculadorHorasService::calcular($fichada);

        $this->assertSame('domingo',                             $resultado['tipo_dia']);
        $this->assertEqualsWithDelta(8.0, $resultado['horas_trabajadas'], 0.01);
        $this->assertEqualsWithDelta(0.0, $resultado['horas_ordinarias'], 0.01);
        $this->assertEqualsWithDelta(0.0, $resultado['horas_extra_50'],   0.01);
        $this->assertEqualsWithDelta(8.0, $resultado['horas_extra_100'],  0.01);
    }

    /**
     * Cuando el estado es FrancoTrab, tipo_dia debe ser 'franco_trabajado'
     * independientemente del día de la semana.
     *
     * FrancoTrab is resolved BEFORE FeriadoService is called, so the alias
     * mock is included defensively but should not be invoked.
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_franco_trabajado_tipo_dia_correcto(): void
    {
        $this->mockReglaHoraExtraQuery(collect([
            $this->makeRegla(horasUmbral: 0.0, porcentajeRecargo: 100.0, orden: 1),
        ]));
        // FeriadoService is NOT called for FrancoTrab (short-circuits before it).
        // Alias mock is omitted intentionally to prove the test passes without it.

        $fecha    = Carbon::parse('2026-03-11'); // Wednesday
        $convenio = $this->makeConvenio();

        $fichada = $this->makeMockFichada(
            horaEntrada: '08:00',
            horaSalida:  '16:00',
            fecha:       $fecha,
            estado:      EstadoFichada::FrancoTrab,
            convenio:    $convenio,
        );

        $resultado = CalculadorHorasService::calcular($fichada);

        $this->assertSame('franco_trabajado', $resultado['tipo_dia']);
        $this->assertEqualsWithDelta(8.0, $resultado['horas_extra_100'], 0.01);
    }

    /**
     * El campo convenio_id del resultado debe coincidir con el id del convenio
     * asignado al empleado.
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_convenio_id_en_resultado(): void
    {
        $this->mockReglaHoraExtraQuery(collect([
            $this->makeRegla(horasUmbral: 8.0, porcentajeRecargo: 0.0, orden: 1),
        ]));
        $this->mockFeriadoServiceNotHoliday();

        $fecha    = Carbon::parse('2026-03-11');
        $convenio = $this->makeConvenio(id: 42);

        $fichada = $this->makeMockFichada(
            horaEntrada: '08:00',
            horaSalida:  '16:00',
            fecha:       $fecha,
            estado:      EstadoFichada::Normal,
            convenio:    $convenio,
        );

        $resultado = CalculadorHorasService::calcular($fichada);

        $this->assertSame(42, $resultado['convenio_id']);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // Tests de turno nocturno cruzando medianoche con feriado
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Turno 18:00 (día 9) → 06:00 (día 10), siendo el día 10 feriado.
     *
     * Tramo 1: 18:00–00:00 = 6 hs → laboral (día 9, lunes)   → ordinarias (umbral 8h)
     * Tramo 2: 00:00–06:00 = 6 hs → feriado (día 10)         → horas_extra_100 (recargo 0 h umbral)
     *
     * horas_trabajadas = 12
     * horas_ordinarias = 6   (tramo laboral, dentro del umbral de 8 h)
     * horas_extra_100  = 6   (tramo feriado, regla umbral=0 / recargo=100%)
     * horas_feriado    = 6
     * tipo_dia         = 'feriado'  (el más prioritario de los dos tramos)
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_turno_nocturno_cruza_medianoche_dia_siguiente_es_feriado(): void
    {
        // FeriadoService: día 9 = laboral, día 10 = feriado
        $mock = Mockery::mock('alias:App\Services\FeriadoService');
        $mock->shouldReceive('esFeriado')
            ->andReturnUsing(function ($carbon) {
                return $carbon->toDateString() === '2026-04-10'; // día 10 = feriado
            });

        // ReglaHoraExtra devuelve reglas para AMBOS tipos de día.
        // El overload retorna la misma colección para cada llamada;
        // el servicio filtra por tipo_dia internamente — aquí simulamos
        // todas las reglas en la misma colección y el mock no filtra,
        // por lo tanto usamos reglas 'toda la jornada' (umbral=0) para simplificar.
        $reglasLaboral  = collect([$this->makeRegla(horasUmbral: 8.0, porcentajeRecargo: 0.0, orden: 1)]);
        $reglasFeriado  = collect([$this->makeRegla(horasUmbral: 0.0, porcentajeRecargo: 100.0, orden: 1)]);

        // El servicio llama dos veces a ::where()->where('tipo_dia', X)->orderBy()->get().
        // Con overload mock hacemos que devuelva en orden: primera llamada = laboral, segunda = feriado.
        $mock2 = Mockery::mock('overload:App\Models\ReglaHoraExtra');
        $mock2->shouldReceive('where')->andReturnSelf();
        $mock2->shouldReceive('orderBy')->andReturnSelf();
        $mock2->shouldReceive('get')
            ->andReturn($reglasLaboral, $reglasFeriado);

        // Fecha del fichada = 9 de abril (lunes)
        $fecha    = Carbon::parse('2026-04-09');
        $convenio = $this->makeConvenio();

        $fichada = $this->makeMockFichada(
            horaEntrada: '18:00',
            horaSalida:  '06:00',
            fecha:       $fecha,
            estado:      EstadoFichada::Normal,
            convenio:    $convenio,
        );

        $resultado = CalculadorHorasService::calcular($fichada);

        $this->assertEqualsWithDelta(12.0, $resultado['horas_trabajadas'], 0.01);
        $this->assertEqualsWithDelta(6.0,  $resultado['horas_ordinarias'], 0.01, 'Tramo laboral: 6 h ordinarias');
        $this->assertEqualsWithDelta(0.0,  $resultado['horas_extra_50'],   0.01);
        $this->assertEqualsWithDelta(6.0,  $resultado['horas_extra_100'],  0.01, 'Tramo feriado: 6 h extra 100%');
        $this->assertEqualsWithDelta(6.0,  $resultado['horas_feriado'],    0.01, 'Solo las 6 h del día feriado');
        $this->assertSame('feriado', $resultado['tipo_dia']);
    }

    /**
     * Turno 18:00 (día 3, feriado) → 06:00 (día 4, sábado).
     *
     * Tramo 1: 18:00–00:00 = 6 hs → feriado (día 3)  → horas_extra_100
     * Tramo 2: 00:00–06:00 = 6 hs → sabado  (día 4)  → reglas de sábado
     *
     * horas_feriado = 6  (solo el tramo del día 3)
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_turno_nocturno_cruza_medianoche_dia_actual_es_feriado(): void
    {
        $mock = Mockery::mock('alias:App\Services\FeriadoService');
        $mock->shouldReceive('esFeriado')
            ->andReturnUsing(function ($carbon) {
                return $carbon->toDateString() === '2026-04-03'; // día 3 = feriado
            });

        $reglasFeriado = collect([$this->makeRegla(horasUmbral: 0.0, porcentajeRecargo: 100.0, orden: 1)]);
        $reglasSabado  = collect([$this->makeRegla(horasUmbral: 0.0, porcentajeRecargo: 50.0,  orden: 1)]);

        $mock2 = Mockery::mock('overload:App\Models\ReglaHoraExtra');
        $mock2->shouldReceive('where')->andReturnSelf();
        $mock2->shouldReceive('orderBy')->andReturnSelf();
        $mock2->shouldReceive('get')
            ->andReturn($reglasFeriado, $reglasSabado);

        // Fecha del fichada = 3 de abril (viernes → feriado)
        $fecha    = Carbon::parse('2026-04-03');
        $convenio = $this->makeConvenio();

        $fichada = $this->makeMockFichada(
            horaEntrada: '18:00',
            horaSalida:  '06:00',
            fecha:       $fecha,
            estado:      EstadoFichada::Normal,
            convenio:    $convenio,
        );

        $resultado = CalculadorHorasService::calcular($fichada);

        $this->assertEqualsWithDelta(12.0, $resultado['horas_trabajadas'], 0.01);
        $this->assertEqualsWithDelta(0.0,  $resultado['horas_ordinarias'], 0.01);
        $this->assertEqualsWithDelta(6.0,  $resultado['horas_extra_50'],   0.01, 'Tramo sábado: 6 h extra 50%');
        $this->assertEqualsWithDelta(6.0,  $resultado['horas_extra_100'],  0.01, 'Tramo feriado: 6 h extra 100%');
        $this->assertEqualsWithDelta(6.0,  $resultado['horas_feriado'],    0.01, 'Solo las 6 h del día feriado');
        $this->assertSame('feriado', $resultado['tipo_dia']);
    }
}
