<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureEmpleadoIsActive
{
    public function handle(Request $request, Closure $next)
    {
        $empleado = auth('empleado')->user();
        if ($empleado && !$empleado->activo) {
            return response()->json(['success' => false, 'message' => 'Empleado inactivo'], 403);
        }
        return $next($request);
    }
}
