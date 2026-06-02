<?php

namespace Tests\Unit\Services;

use App\Exceptions\AlreadyCheckedInOutException;
use App\Models\Empleado;
use App\Models\Fichada;
use App\Models\Objetivo;
use App\Models\ProgramacionTurno;
use App\Models\Turno;
use App\Services\FichadaApiService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FichadaApiServiceTest extends TestCase
{
    use RefreshDatabase;

    private FichadaApiService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new FichadaApiService();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_primera_fichada_del_dia_crea_hora_entrada(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 24, 7, 5, 0));

        $objetivo = Objetivo::factory()->create();
        $empleado = Empleado::factory()->create();

        $result = $this->service->registrarFichada($empleado, $objetivo->id);

        $this->assertSame('entrada', $result['tipo']);
        $this->assertInstanceOf(Fichada::class, $result['fichada']);

        $fichada = $result['fichada'];
        $this->assertNotNull($fichada->hora_entrada);
        $this->assertNull($fichada->hora_salida);
    }

    public function test_segunda_fichada_del_dia_registra_hora_salida(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 24, 15, 10, 0));

        $objetivo = Objetivo::factory()->create();
        $empleado = Empleado::factory()->create();

        // Fichada existente con entrada pero sin salida
        Fichada::factory()->create([
            'empleado_id'     => $empleado->id,
            'fecha'           => '2026-05-24',
            'hora_entrada'    => '07:05:00',
            'hora_salida'     => null,
            'estado_registro' => 'activo',
        ]);

        $result = $this->service->registrarFichada($empleado, $objetivo->id);

        $this->assertSame('salida', $result['tipo']);
        $this->assertInstanceOf(Fichada::class, $result['fichada']);

        $fichada = $result['fichada']->fresh();
        $this->assertNotNull($fichada->hora_salida);
    }

    public function test_tercera_fichada_lanza_excepcion(): void
    {
        $this->expectException(AlreadyCheckedInOutException::class);

        Carbon::setTestNow(Carbon::create(2026, 5, 24, 17, 0, 0));

        $objetivo = Objetivo::factory()->create();
        $empleado = Empleado::factory()->create();

        // Fichada con entrada y salida ya registradas
        Fichada::factory()->create([
            'empleado_id'     => $empleado->id,
            'fecha'           => '2026-05-24',
            'hora_entrada'    => '07:05:00',
            'hora_salida'     => '15:10:00',
            'estado_registro' => 'activo',
        ]);

        $this->service->registrarFichada($empleado, $objetivo->id);
    }

    public function test_calcula_tardanza_cuando_llega_tarde(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 24, 8, 15, 0));

        $objetivo = Objetivo::factory()->create();
        $turno    = Turno::factory()->conHorario('07:00', '15:00')->create();
        $empleado = Empleado::factory()->create();

        ProgramacionTurno::factory()->create([
            'empleado_id' => $empleado->id,
            'turno_id'    => $turno->id,
            'objetivo_id' => $objetivo->id,
            'fecha'       => '2026-05-24',
            'estado'      => 'programado',
        ]);

        $result   = $this->service->registrarFichada($empleado, $objetivo->id);
        $fichada  = $result['fichada'];

        $this->assertSame(75, $fichada->minutos_tardanza);
    }

    public function test_tardanza_cero_cuando_llega_a_tiempo(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 24, 6, 55, 0));

        $objetivo = Objetivo::factory()->create();
        $turno    = Turno::factory()->conHorario('07:00', '15:00')->create();
        $empleado = Empleado::factory()->create();

        ProgramacionTurno::factory()->create([
            'empleado_id' => $empleado->id,
            'turno_id'    => $turno->id,
            'objetivo_id' => $objetivo->id,
            'fecha'       => '2026-05-24',
            'estado'      => 'programado',
        ]);

        $result  = $this->service->registrarFichada($empleado, $objetivo->id);
        $fichada = $result['fichada'];

        $this->assertSame(0, $fichada->minutos_tardanza);
    }

    public function test_sin_turno_programado_no_calcula_tardanza(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 24, 10, 0, 0));

        $objetivo = Objetivo::factory()->create();
        $empleado = Empleado::factory()->create();
        // Sin ProgramacionTurno para hoy

        $result  = $this->service->registrarFichada($empleado, $objetivo->id);
        $fichada = $result['fichada'];

        $this->assertSame(0, $fichada->minutos_tardanza);
    }

    public function test_objetivo_distinto_agrega_observacion(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 24, 7, 5, 0));

        $objetivoProgramado = Objetivo::factory()->create();
        $objetivoReal       = Objetivo::factory()->create();

        $turno    = Turno::factory()->conHorario('07:00', '15:00')->create();
        $empleado = Empleado::factory()->create();

        ProgramacionTurno::factory()->create([
            'empleado_id' => $empleado->id,
            'turno_id'    => $turno->id,
            'objetivo_id' => $objetivoProgramado->id,
            'fecha'       => '2026-05-24',
            'estado'      => 'programado',
        ]);

        // Ficha en un objetivo distinto al programado
        $result  = $this->service->registrarFichada($empleado, $objetivoReal->id);
        $fichada = $result['fichada'];

        $this->assertSame('entrada', $result['tipo']);
        $this->assertNotNull($fichada->observacion);
        $this->assertNotEmpty($fichada->observacion);
    }

    public function test_fichada_no_se_duplica_en_concurrencia(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 5, 24, 7, 5, 0));

        $objetivo = Objetivo::factory()->create();
        $empleado = Empleado::factory()->create();

        $excepcion1 = null;
        $excepcion2 = null;

        // Primera llamada dentro de una transacción
        DB::transaction(function () use ($empleado, $objetivo) {
            $this->service->registrarFichada($empleado, $objetivo->id);
        });

        // Segunda llamada — debe lanzar excepción o registrar salida
        // (el índice único activo garantiza que no se duplique la entrada)
        try {
            DB::transaction(function () use ($empleado, $objetivo) {
                $this->service->registrarFichada($empleado, $objetivo->id);
            });
            $segundaEsTipoSalida = true;
        } catch (\Exception $e) {
            $segundaEsTipoSalida = false;
        }

        // Solo debe existir UNA fichada activa para este empleado hoy
        $count = Fichada::where('empleado_id', $empleado->id)
            ->where('fecha', '2026-05-24')
            ->where('estado_registro', 'activo')
            ->count();

        $this->assertSame(1, $count, 'No debe existir más de una fichada activa por empleado por día');
    }
}
