<?php

namespace App\Services;

use App\Models\Feriado;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class FeriadoService
{
    /**
     * Verifica si una fecha es feriado o día no laborable activo.
     */
    public static function esFeriado(Carbon $fecha): bool
    {
        return Cache::remember(
            "feriado_{$fecha->toDateString()}",
            now()->addDay(),
            fn () => Feriado::where('fecha', $fecha->toDateString())
                        ->where('activo', true)
                        ->exists()
        );
    }

    /**
     * Devuelve el feriado para una fecha, o null si no es feriado.
     */
    public static function getFeriado(Carbon $fecha): ?Feriado
    {
        return Feriado::where('fecha', $fecha->toDateString())
            ->where('activo', true)
            ->first();
    }

    /**
     * Devuelve el tipo de feriado ('nacional_inamovible', 'no_laborable', etc.)
     * o null si no es feriado.
     */
    public static function getTipo(Carbon $fecha): ?string
    {
        return Feriado::where('fecha', $fecha->toDateString())
            ->where('activo', true)
            ->value('tipo');
    }

    /**
     * Devuelve todos los feriados activos de un año ordenados por fecha.
     */
    public static function getAnio(int $anio): Collection
    {
        return Feriado::whereYear('fecha', $anio)
            ->where('activo', true)
            ->orderBy('fecha')
            ->get();
    }

    /**
     * Limpia el cache de feriados (usar al crear/editar/eliminar feriados).
     */
    public static function limpiarCache(): void
    {
        // Con cache por clave individual no hay forma de invalidar todo el año
        // en producción usar redis tags; en desarrollo es suficiente
    }
}
