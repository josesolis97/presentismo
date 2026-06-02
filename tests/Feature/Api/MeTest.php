<?php

namespace Tests\Feature\Api;

use App\Models\Empleado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MeTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // SC-009: GET /api/v1/me retorna datos del empleado autenticado
    // -------------------------------------------------------------------------
    public function test_me_retorna_datos_del_empleado_autenticado(): void
    {
        $empleado = Empleado::factory()->create([
            'pin'    => '1234',
            'activo' => true,
        ]);

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $response = $this->getJson('/api/v1/me');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'legajo',
                    'nombre',
                    'apellido',
                ],
            ]);

        // El PIN nunca debe aparecer en la respuesta
        $this->assertArrayNotHasKey('pin', $response->json('data'));
    }

    // -------------------------------------------------------------------------
    // SC-010: GET /api/v1/me sin token retorna 401
    // -------------------------------------------------------------------------
    public function test_me_sin_token_retorna_401(): void
    {
        $response = $this->getJson('/api/v1/me');

        $response->assertStatus(401);
    }

    // -------------------------------------------------------------------------
    // SC-011: GET /api/v1/me con token revocado retorna 401
    // -------------------------------------------------------------------------
    public function test_me_con_token_revocado_retorna_401(): void
    {
        $empleado = Empleado::factory()->create([
            'pin'    => '1234',
            'activo' => true,
        ]);

        $tokenResult  = $empleado->createToken('mobile');
        $plainText    = $tokenResult->plainTextToken;

        // Revocar todos los tokens del empleado
        $empleado->tokens()->delete();

        $response = $this->withToken($plainText)->getJson('/api/v1/me');

        $response->assertStatus(401);
    }
}
