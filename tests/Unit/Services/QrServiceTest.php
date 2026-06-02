<?php

namespace Tests\Unit\Services;

use App\Exceptions\InvalidQrException;
use App\Services\QrService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class QrServiceTest extends TestCase
{
    private QrService $service;

    protected function setUp(): void
    {
        parent::setUp();
        putenv('QR_SECRET_KEY=test-secret-key-for-testing');
        Carbon::setTestNow(Carbon::create(2026, 5, 24, 10, 0, 0));
        $this->service = new QrService();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function currentBucket(): int
    {
        return (int) floor(Carbon::now()->timestamp / 300);
    }

    private function makeQrToken(int $objetivoId, int $bucket): string
    {
        $secret = env('QR_SECRET_KEY', 'test-secret');
        $hash   = substr(hash_hmac('sha256', "{$objetivoId}:{$bucket}", $secret), 0, 32);
        return json_encode(['objetivo_id' => $objetivoId, 'bucket' => $bucket, 'hash' => $hash]);
    }

    public function test_generate_qr_data_returns_valid_structure(): void
    {
        $result = $this->service->generateQrData(5);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('qr_content', $result);
        $this->assertArrayHasKey('expires_in_seconds', $result);
        $this->assertArrayHasKey('bucket', $result);
    }

    public function test_qr_content_is_valid_json_with_required_keys(): void
    {
        $result  = $this->service->generateQrData(5);
        $decoded = json_decode($result['qr_content'], true);

        $this->assertNotNull($decoded, 'qr_content debe ser JSON válido');
        $this->assertArrayHasKey('objetivo_id', $decoded);
        $this->assertArrayHasKey('bucket', $decoded);
        $this->assertArrayHasKey('hash', $decoded);
        $this->assertSame(5, $decoded['objetivo_id']);
    }

    public function test_validate_qr_token_accepts_current_bucket(): void
    {
        $bucket = $this->currentBucket();
        $token  = $this->makeQrToken(7, $bucket);

        $objetivoId = $this->service->validateQrToken($token);

        $this->assertSame(7, $objetivoId);
    }

    public function test_validate_qr_token_accepts_previous_bucket(): void
    {
        $bucket = $this->currentBucket() - 1;
        $token  = $this->makeQrToken(7, $bucket);

        $objetivoId = $this->service->validateQrToken($token);

        $this->assertSame(7, $objetivoId);
    }

    public function test_validate_qr_token_rejects_expired_bucket(): void
    {
        $this->expectException(InvalidQrException::class);

        $bucket = $this->currentBucket() - 2;
        $token  = $this->makeQrToken(7, $bucket);

        $this->service->validateQrToken($token);
    }

    public function test_validate_qr_token_rejects_future_bucket(): void
    {
        $this->expectException(InvalidQrException::class);

        $bucket = $this->currentBucket() + 1;
        $token  = $this->makeQrToken(7, $bucket);

        $this->service->validateQrToken($token);
    }

    public function test_validate_qr_token_rejects_tampered_hash(): void
    {
        $this->expectException(InvalidQrException::class);

        $bucket  = $this->currentBucket();
        $payload = ['objetivo_id' => 7, 'bucket' => $bucket, 'hash' => 'hash-invalido-manipulado-12345'];
        $token   = json_encode($payload);

        $this->service->validateQrToken($token);
    }

    public function test_validate_qr_token_rejects_invalid_json(): void
    {
        $this->expectException(InvalidQrException::class);

        $this->service->validateQrToken('esto-no-es-json');
    }
}
