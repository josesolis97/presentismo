<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProgramacionTurno;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TurnoController extends Controller
{
    public function hoy(Request $request): JsonResponse
    {
        $empleado = auth('empleado')->user();

        $programaciones = ProgramacionTurno::where('empleado_id', $empleado->id)
            ->whereDate('fecha', Carbon::today())
            ->where('estado', '!=', 'cancelado')
            ->with(['turno', 'objetivo'])
            ->get()
            ->sortBy(fn ($p) => $p->turno?->hora_entrada ?? '99:99')
            ->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'tiene_turno'    => $programaciones->isNotEmpty(),
                'programaciones' => $programaciones,
                'programacion'   => $programaciones->first(), // backwards compatibility
            ],
        ]);
    }
}
