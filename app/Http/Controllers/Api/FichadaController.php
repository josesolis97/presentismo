<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fichada;
use App\Services\FichadaApiService;
use App\Services\QrService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class FichadaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $empleado = auth('empleado')->user();
        $mes      = $request->query('mes', Carbon::now()->format('Y-m'));
        $limit    = (int) $request->query('limit', 30);

        try {
            $inicio = Carbon::createFromFormat('Y-m', $mes)->startOfMonth();
            $fin    = Carbon::createFromFormat('Y-m', $mes)->endOfMonth();
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Formato de mes inválido',
            ], 422);
        }

        $fichadas = Fichada::where('empleado_id', $empleado->id)
            ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
            ->where('estado_registro', 'activo')
            ->orderBy('fecha', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data'    => [
                'fichadas' => $fichadas,
                'total'    => $fichadas->count(),
                'mes'      => $mes,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate(['qr_token' => 'required|string']);

        $empleado = auth('empleado')->user();

        // Rate limit por empleado
        $key = 'fichadas_' . $empleado->id;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->json([
                'success' => false,
                'message' => 'Demasiados intentos',
            ], 429);
        }
        RateLimiter::hit($key, 60);

        $qrService      = app(QrService::class);
        $fichadaService = app(FichadaApiService::class);

        $objetivoId = $qrService->validateQrToken($request->qr_token);
        $resultado  = $fichadaService->registrarFichada($empleado, $objetivoId);

        $status = $resultado['tipo'] === 'entrada' ? 201 : 200;

        return response()->json(['success' => true, 'data' => $resultado], $status);
    }
}
