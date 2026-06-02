<?php

namespace Tests\Feature\Api;

use App\Models\Empleado;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // SC-001: Login exitoso con legajo y pin válidos
    // -------------------------------------------------------------------------
    public function test_login_exitoso_con_legajo_y_pin_validos(): void
    {
        $empleado = Empleado::factory()->create([
            'pin'    => '1234',
            'activo' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'legajo' => $empleado->legajo,
            'pin'    => '1234',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'token',
                    'empleado' => ['id'],
                ],
            ]);

        $this->assertIsString($response->json('data.token'));
    }

    // -------------------------------------------------------------------------
    // SC-002: Login falla con legajo inexistente
    // -------------------------------------------------------------------------
    public function test_login_falla_legajo_inexistente(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'legajo' => '9999',
            'pin'    => '1234',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false);

        $this->messageLoginError = $response->json('message');
    }

    // -------------------------------------------------------------------------
    // SC-003: Login falla con pin incorrecto — mismo mensaje que legajo inexistente
    // -------------------------------------------------------------------------
    public function test_login_falla_pin_incorrecto(): void
    {
        $empleado = Empleado::factory()->create([
            'pin'    => '1234',
            'activo' => true,
        ]);

        $responseInexistente = $this->postJson('/api/v1/auth/login', [
            'legajo' => '9999',
            'pin'    => '0000',
        ]);

        $responsePinMalo = $this->postJson('/api/v1/auth/login', [
            'legajo' => $empleado->legajo,
            'pin'    => '9999',
        ]);

        $responseInexistente->assertStatus(401)->assertJsonPath('success', false);
        $responsePinMalo->assertStatus(401)->assertJsonPath('success', false);

        // Ambos deben retornar el mismo mensaje (evitar enumeración de usuarios)
        $this->assertSame(
            $responseInexistente->json('message'),
            $responsePinMalo->json('message')
        );
    }

    // -------------------------------------------------------------------------
    // SC-004: Login falla con empleado inactivo
    // -------------------------------------------------------------------------
    public function test_login_falla_empleado_inactivo(): void
    {
        $empleado = Empleado::factory()->inactivo()->create([
            'pin' => '1234',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'legajo' => $empleado->legajo,
            'pin'    => '1234',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    // -------------------------------------------------------------------------
    // SC-005: Login falla sin campos requeridos
    // -------------------------------------------------------------------------
    public function test_login_falla_sin_campos_requeridos(): void
    {
        $response = $this->postJson('/api/v1/auth/login', []);

        $response->assertStatus(422);
    }

    // -------------------------------------------------------------------------
    // SC-006: Login respeta rate limit (5 intentos → 6to retorna 429)
    // -------------------------------------------------------------------------
    public function test_login_respeta_rate_limit(): void
    {
        // Limpiar cualquier rate limit previo
        RateLimiter::clear('login_' . request()->ip());

        // 5 intentos fallidos
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'legajo' => '9999',
                'pin'    => 'wrong',
            ]);
        }

        // El 6to intento debe retornar 429
        $response = $this->postJson('/api/v1/auth/login', [
            'legajo' => '9999',
            'pin'    => 'wrong',
        ]);

        $response->assertStatus(429);
    }

    // -------------------------------------------------------------------------
    // SC-007: Logout exitoso
    // -------------------------------------------------------------------------
    public function test_logout_exitoso(): void
    {
        $empleado = Empleado::factory()->create([
            'pin'    => '1234',
            'activo' => true,
        ]);

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $response = $this->postJson('/api/v1/auth/logout');

        $response->assertStatus(200);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $empleado->id,
        ]);
    }

    // -------------------------------------------------------------------------
    // SC-008: Logout sin token retorna 401
    // -------------------------------------------------------------------------
    public function test_logout_sin_token(): void
    {
        $response = $this->postJson('/api/v1/auth/logout');

        $response->assertStatus(401);
    }
}
