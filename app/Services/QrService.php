<?php

namespace App\Services;

use App\Exceptions\InvalidQrException;
use Carbon\Carbon;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrService
{
    private string $secret;

    public function __construct()
    {
        $this->secret = env('QR_SECRET_KEY', 'default-secret');
    }

    private function currentBucket(): int
    {
        return (int) floor(Carbon::now()->timestamp / 300);
    }

    private function makeHash(int $objetivoId, int $bucket): string
    {
        $payload = "{$objetivoId}:{$bucket}";
        return substr(hash_hmac('sha256', $payload, $this->secret), 0, 32);
    }

    public function generateQrData(int $objetivoId): array
    {
        $bucket = $this->currentBucket();
        $hash   = $this->makeHash($objetivoId, $bucket);

        $qrContent = json_encode([
            'objetivo_id' => $objetivoId,
            'bucket'      => $bucket,
            'hash'        => $hash,
        ]);

        $expiresInSeconds = 300 - (Carbon::now()->timestamp % 300);

        return [
            'qr_content'        => $qrContent,
            'expires_in_seconds' => $expiresInSeconds,
            'bucket'            => $bucket,
        ];
    }

    public function validateQrToken(string $qrToken): int
    {
        $data = json_decode($qrToken, true);

        if (! is_array($data)) {
            throw new InvalidQrException('QR inválido: JSON mal formado');
        }

        if (! isset($data['objetivo_id'], $data['bucket'], $data['hash'])) {
            throw new InvalidQrException('QR inválido: faltan campos requeridos');
        }

        $objetivoId = (int) $data['objetivo_id'];
        $bucket     = (int) $data['bucket'];
        $hash       = $data['hash'];

        $currentBucket = $this->currentBucket();

        if ($bucket < $currentBucket - 1 || $bucket > $currentBucket) {
            throw new InvalidQrException('QR expirado o con bucket inválido');
        }

        $expectedHash = $this->makeHash($objetivoId, $bucket);

        if (! hash_equals($expectedHash, $hash)) {
            throw new InvalidQrException('QR inválido: hash no coincide');
        }

        return $objetivoId;
    }

    public function generateQrImageBase64(int $objetivoId): string
    {
        $data = $this->generateQrData($objetivoId);

        $options = new QROptions([
            'outputType'  => 'png',
            'outputBase64' => true,
        ]);

        return (new QRCode($options))->render($data['qr_content']);
    }
}
