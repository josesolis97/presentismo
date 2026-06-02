<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Empleado;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'legajo' => 'required|string',
            'pin'    => 'required|string',
        ]);

        // Rate limit ANTES de verificar credenciales
        $key = 'login_' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json([
                'success' => false,
                'message' => 'Demasiados intentos',
            ], 429);
        }
        RateLimiter::hit($key, 60);

        // Anti-enumeración: mismo mensaje para legajo inexistente y PIN incorrecto
        $empleado = Empleado::where('legajo', $request->legajo)->first();

        if ($empleado === null || ! Hash::check($request->pin, $empleado->pin)) {
            return response()->json([
                'success' => false,
                'message' => 'Legajo o PIN inválido',
            ], 401);
        }

        if (! $empleado->activo) {
            return response()->json([
                'success' => false,
                'message' => 'Empleado inactivo',
            ], 403);
        }

        $token = $empleado->createToken('mobile')->plainTextToken;

        return response()->json([
            'success' => true,
            'data'    => [
                'token'      => $token,
                'token_type' => 'Bearer',
                'empleado'   => [
                    'id'       => $empleado->id,
                    'legajo'   => $empleado->legajo,
                    'nombre'   => $empleado->nombre,
                    'apellido' => $empleado->apellido,
                ],
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        auth('empleado')->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'data'    => ['message' => 'Sesión cerrada'],
        ]);
    }
}
