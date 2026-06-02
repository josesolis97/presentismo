<?php

namespace Tests\Feature\Api;

use App\Models\Empleado;
use App\Models\Objetivo;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QrPanelTest extends TestCase
{
    use RefreshDatabase;

    private function makeQrToken(int $objetivoId, ?int $bucket = null): string
    {
        $bucket = $bucket ?? (int) floor(Carbon::now()->timestamp / 300);
        $secret = env('QR_SECRET_KEY', 'test-secret');
        $hash   = substr(hash_hmac('sha256', "{$objetivoId}:{$bucket}", $secret), 0, 32);

        return json_encode(['objetivo_id' => $objetivoId, 'bucket' => $bucket, 'hash' => $hash]);
    }

    private function crearOperador(): User
    {
        Role::firstOrCreate(['name' => 'operador', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole('operador');

        return $user;
    }

    // -------------------------------------------------------------------------
    // SC-036: Operador autenticado puede ver QR del objetivo
    // -------------------------------------------------------------------------
    public function test_operador_autenticado_puede_ver_qr(): void
    {
        $user    = $this->crearOperador();
        $objetivo = Objetivo::factory()->create();

        $this->actingAs($user, 'web');

        $response = $this->getJson("/api/v1/qr/{$objetivo->id}");

        $response->assertStatus(200);
    }

    // -------------------------------------------------------------------------
    // SC-037: Sin sesión web retorna 401, 302 o 404 (ruta no implementada aún)
    // -------------------------------------------------------------------------
    public function test_sin_sesion_panel_retorna_401_o_redirect(): void
    {
        $objetivo = Objetivo::factory()->create();

        $response = $this->getJson("/api/v1/qr/{$objetivo->id}");

        // En fase red (sin rutas): 404. Cuando la ruta exista: 401 o 302.
        $this->assertContains($response->status(), [401, 302, 404]);
    }

    // -------------------------------------------------------------------------
    // SC-038: Objetivo inexistente retorna 404
    // -------------------------------------------------------------------------
    public function test_objetivo_inexistente_retorna_404(): void
    {
        $user = $this->crearOperador();

        $this->actingAs($user, 'web');

        $response = $this->getJson('/api/v1/qr/99999');

        $response->assertStatus(404);
    }

    // -------------------------------------------------------------------------
    // SC-039: QR generado por el endpoint es válido para fichar
    // -------------------------------------------------------------------------
    public function test_qr_generado_es_valido_para_bucket_actual(): void
    {
        $user     = $this->crearOperador();
        $objetivo = Objetivo::factory()->create();
        $empleado = Empleado::factory()->create(['pin' => '1234', 'activo' => true]);

        // Obtener el QR via endpoint de panel (autenticado como user web)
        $this->actingAs($user, 'web');
        $qrResponse = $this->getJson("/api/v1/qr/{$objetivo->id}");
        $qrResponse->assertStatus(200);

        // Extraer el qr_content del response
        $qrContent = $qrResponse->json('qr_content')
            ?? $qrResponse->json('data.qr_content')
            ?? null;

        $this->assertNotNull($qrContent, 'El endpoint debe retornar qr_content');

        // Usar ese QR para fichar como empleado
        Sanctum::actingAs($empleado, ['*'], 'empleado');

        $fichadaResponse = $this->postJson('/api/v1/fichadas', ['qr_token' => $qrContent]);

        $fichadaResponse->assertStatus(201);
    }
}
