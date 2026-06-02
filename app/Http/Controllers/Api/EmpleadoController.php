<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmpleadoController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $empleado = auth('empleado')->user()->load(['sector', 'cargo', 'objetivo']);

        return response()->json([
            'success' => true,
            'data'    => $empleado,
        ]);
    }
}
