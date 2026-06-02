<?php

namespace App\Observers;

use App\Models\Feriado;
use Illuminate\Support\Facades\Cache;

class FeriadoObserver
{
    public function saved(Feriado $feriado): void
    {
        Cache::forget("feriado_{$feriado->fecha->toDateString()}");

        // Si cambió la fecha, limpiar también la fecha anterior
        if ($feriado->wasChanged('fecha') && $feriado->getOriginal('fecha')) {
            Cache::forget('feriado_' . \Carbon\Carbon::parse($feriado->getOriginal('fecha'))->toDateString());
        }
    }

    public function deleted(Feriado $feriado): void
    {
        Cache::forget("feriado_{$feriado->fecha->toDateString()}");
    }
}
