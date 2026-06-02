<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Objetivo;
use App\Services\QrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QrController extends Controller
{
    public function show(Request $request, int $objetivoId): JsonResponse
    {
        $objetivo = Objetivo::findOrFail($objetivoId);

        $qrService = app(QrService::class);
        $data      = $qrService->generateQrData($objetivo->id);

        return response()->json([
            'success' => true,
            'data'    => array_merge($data, [
                'objetivo_id'     => $objetivo->id,
                'objetivo_nombre' => $objetivo->nombre,
            ]),
        ]);
    }
}
