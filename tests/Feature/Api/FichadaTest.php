<?php

namespace Tests\Feature\Api;

use App\Models\Empleado;
use App\Models\Fichada;
use App\Models\Objetivo;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FichadaTest extends TestCase
{
    use RefreshDatabase;

    private function makeQrToken(int $objetivoId, ?int $bucket = null): string
    {
        $bucket = $bucket ?? (int) floor(Carbon::now()->timestamp / 300);
        $secret = env('QR_SECRET_KEY', 'test-secret');
        $hash   = substr(hash_hmac('sha256', "{$objetivoId}:{$bucket}", $secret), 0, 32);

        return json_encode(['objetivo_id' => $objetivoId, 'bucket' => $bucket, 'hash' => $hash]);
    }

    // =========================================================================
    // GET /api/v1/fichadas
    // =========================================================================

    // -------------------------------------------------------------------------
    // SC-016: Retorna fichadas del mes actual por defecto
    // -------------------------------------------------------------------------
    public function test_get_fichadas_retorna_mes_actual_por_defecto(): void
    {
        $empleado = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);

        Fichada::factory()->count(2)->create([
            'empleado_id' => $empleado->id,
            'fecha'       => Carbon::today()->toDateString(),
        ]);

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $response = $this->getJson('/api/v1/fichadas');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data.fichadas')
            ->assertJsonPath('data.mes', Carbon::now()->format('Y-m'));
    }

    // -------------------------------------------------------------------------
    // SC-017: Filtra fichadas por mes específico
    // -------------------------------------------------------------------------
    public function test_get_fichadas_filtra_por_mes_especifico(): void
    {
        $empleado = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);

        $mesAnterior = Carbon::now()->subMonth();

        // Fichada en el mes anterior
        Fichada::factory()->create([
            'empleado_id' => $empleado->id,
            'fecha'       => $mesAnterior->copy()->startOfMonth()->toDateString(),
        ]);

        // Fichada en el mes actual
        Fichada::factory()->create([
            'empleado_id' => $empleado->id,
            'fecha'       => Carbon::today()->toDateString(),
        ]);

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $mesFiltro  = $mesAnterior->format('Y-m');
        $response   = $this->getJson("/api/v1/fichadas?mes={$mesFiltro}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data.fichadas')
            ->assertJsonPath('data.mes', $mesFiltro);
    }

    // -------------------------------------------------------------------------
    // SC-019: Mes sin datos retorna lista vacía
    // -------------------------------------------------------------------------
    public function test_get_fichadas_mes_sin_datos_retorna_lista_vacia(): void
    {
        $empleado = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $response = $this->getJson('/api/v1/fichadas?mes=2020-01');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.fichadas', []);
    }

    // -------------------------------------------------------------------------
    // SC-020: GET sin token retorna 401
    // -------------------------------------------------------------------------
    public function test_get_fichadas_sin_token_retorna_401(): void
    {
        $response = $this->getJson('/api/v1/fichadas');

        $response->assertStatus(401);
    }

    // =========================================================================
    // POST /api/v1/fichadas
    // =========================================================================

    // -------------------------------------------------------------------------
    // SC-021: Primera fichada crea hora de entrada
    // -------------------------------------------------------------------------
    public function test_post_primera_fichada_crea_hora_entrada(): void
    {
        $empleado = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);
        $objetivo = Objetivo::factory()->create();

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $qrToken  = $this->makeQrToken($objetivo->id);
        $response = $this->postJson('/api/v1/fichadas', ['qr_token' => $qrToken]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tipo', 'entrada');

        $this->assertNotNull($response->json('data.fichada.hora_entrada'));
    }

    // -------------------------------------------------------------------------
    // SC-022: Segunda fichada registra hora de salida
    // -------------------------------------------------------------------------
    public function test_post_segunda_fichada_registra_hora_salida(): void
    {
        $empleado = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);
        $objetivo = Objetivo::factory()->create();

        // Fichada preexistente con entrada pero sin salida
        Fichada::factory()->conEntrada('07:00')->create([
            'empleado_id'     => $empleado->id,
            'fecha'           => Carbon::today()->toDateString(),
            'hora_salida'     => null,
            'estado_registro' => 'activo',
        ]);

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $qrToken  = $this->makeQrToken($objetivo->id);
        $response = $this->postJson('/api/v1/fichadas', ['qr_token' => $qrToken]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tipo', 'salida');

        $this->assertNotNull($response->json('data.fichada.hora_salida'));
    }

    // -------------------------------------------------------------------------
    // SC-023: Tercera fichada (ambas horas ya registradas) retorna 409
    // -------------------------------------------------------------------------
    public function test_post_tercera_fichada_retorna_409(): void
    {
        $empleado = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);
        $objetivo = Objetivo::factory()->create();

        // Fichada completa (entrada y salida ya registradas)
        Fichada::factory()->conEntradaYSalida('07:00', '15:00')->create([
            'empleado_id'     => $empleado->id,
            'fecha'           => Carbon::today()->toDateString(),
            'estado_registro' => 'activo',
        ]);

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $qrToken  = $this->makeQrToken($objetivo->id);
        $response = $this->postJson('/api/v1/fichadas', ['qr_token' => $qrToken]);

        $response->assertStatus(409)
            ->assertJsonPath('success', false);
    }

    // -------------------------------------------------------------------------
    // SC-024: QR con hash inválido retorna 422
    // -------------------------------------------------------------------------
    public function test_post_qr_con_hash_invalido_retorna_422(): void
    {
        $empleado = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);
        $objetivo = Objetivo::factory()->create();

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $bucket  = (int) floor(Carbon::now()->timestamp / 300);
        $payload = ['objetivo_id' => $objetivo->id, 'bucket' => $bucket, 'hash' => 'hash-manipulado-invalido-12345678'];
        $token   = json_encode($payload);

        $response = $this->postJson('/api/v1/fichadas', ['qr_token' => $token]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    // -------------------------------------------------------------------------
    // SC-025: QR con bucket expirado (current - 2) retorna 422
    // -------------------------------------------------------------------------
    public function test_post_qr_con_bucket_expirado_retorna_422(): void
    {
        $empleado = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);
        $objetivo = Objetivo::factory()->create();

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $bucketExpirado = (int) floor(Carbon::now()->timestamp / 300) - 2;
        $token          = $this->makeQrToken($objetivo->id, $bucketExpirado);

        $response = $this->postJson('/api/v1/fichadas', ['qr_token' => $token]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    // -------------------------------------------------------------------------
    // SC-026: QR con bucket futuro (current + 1) retorna 422
    // -------------------------------------------------------------------------
    public function test_post_qr_con_bucket_futuro_retorna_422(): void
    {
        $empleado = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);
        $objetivo = Objetivo::factory()->create();

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $bucketFuturo = (int) floor(Carbon::now()->timestamp / 300) + 1;
        $token        = $this->makeQrToken($objetivo->id, $bucketFuturo);

        $response = $this->postJson('/api/v1/fichadas', ['qr_token' => $token]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    // -------------------------------------------------------------------------
    // SC-027: QR malformado (no es JSON) retorna 422
    // -------------------------------------------------------------------------
    public function test_post_qr_malformado_retorna_422(): void
    {
        $empleado = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $response = $this->postJson('/api/v1/fichadas', ['qr_token' => 'no es json']);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    // -------------------------------------------------------------------------
    // SC-034: POST sin token retorna 401
    // -------------------------------------------------------------------------
    public function test_post_sin_token_retorna_401(): void
    {
        $objetivo = Objetivo::factory()->create();
        $token    = $this->makeQrToken($objetivo->id);

        $response = $this->postJson('/api/v1/fichadas', ['qr_token' => $token]);

        $response->assertStatus(401);
    }

    // -------------------------------------------------------------------------
    // SC-035: Empleado inactivo retorna 403
    // -------------------------------------------------------------------------
    public function test_post_empleado_inactivo_retorna_403(): void
    {
        $empleado = Empleado::factory()->inactivo()->create(['pin' => '1234']);
        $objetivo = Objetivo::factory()->create();

        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $token    = $this->makeQrToken($objetivo->id);
        $response = $this->postJson('/api/v1/fichadas', ['qr_token' => $token]);

        $response->assertStatus(403)
            ->assertJsonPath('success', false);
    }
}
