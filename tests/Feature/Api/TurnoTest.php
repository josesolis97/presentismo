<?php

namespace Tests\Feature\Api;

use App\Models\Empleado;
use App\Models\Objetivo;
use App\Models\ProgramacionTurno;
use App\Models\Turno;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TurnoTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // SC-012: Retorna turno programado para hoy
    // -------------------------------------------------------------------------
    public function test_retorna_turno_programado_para_hoy(): void
    {
        $empleado  = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);
        $turno     = Turno::factory()->create();
        $objetivo  = Objetivo::factory()->create();

        ProgramacionTurno::factory()->create([
            'empleado_id' => $empleado->id,
            'turno_id'    => $turno->id,
            'objetivo_id' => $objetivo->id,
            'fecha'       => Carbon::today()->toDateString(),
            'estado'      => 'programado',
        ]);

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $response = $this->getJson('/api/v1/turno/hoy');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tiene_turno', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'tiene_turno',
                    'programacion' => [
                        'id',
                        'fecha',
                        'turno',
                        'objetivo',
                    ],
                ],
            ]);
    }

    // -------------------------------------------------------------------------
    // SC-013: Retorna sin_turno cuando no hay programación para hoy
    // -------------------------------------------------------------------------
    public function test_retorna_sin_turno_cuando_no_hay_programacion(): void
    {
        $empleado = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $response = $this->getJson('/api/v1/turno/hoy');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tiene_turno', false)
            ->assertJsonPath('data.programacion', null);
    }

    // -------------------------------------------------------------------------
    // SC-014: Turno cancelado se trata como sin_turno
    // -------------------------------------------------------------------------
    public function test_turno_cancelado_se_trata_como_sin_turno(): void
    {
        $empleado = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);
        $turno    = Turno::factory()->create();

        ProgramacionTurno::factory()->create([
            'empleado_id' => $empleado->id,
            'turno_id'    => $turno->id,
            'fecha'       => Carbon::today()->toDateString(),
            'estado'      => 'cancelado',
        ]);

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $response = $this->getJson('/api/v1/turno/hoy');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tiene_turno', false);
    }

    // -------------------------------------------------------------------------
    // SC-015: GET /api/v1/turno/hoy sin token retorna 401
    // -------------------------------------------------------------------------
    public function test_turno_hoy_sin_token_retorna_401(): void
    {
        $response = $this->getJson('/api/v1/turno/hoy');

        $response->assertStatus(401);
    }
}
