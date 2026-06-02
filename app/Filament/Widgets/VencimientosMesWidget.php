<?php

namespace App\Filament\Widgets;

use App\Models\Ausencia;
use Carbon\Carbon;
use Filament\Widgets\Widget;

class VencimientosMesWidget extends Widget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.vencimientos-mes';

    public function getVencimientos(): array
    {
        $hoy    = today();
        $finMes = $hoy->copy()->endOfMonth();

        return Ausencia::with('empleado.sector')
            ->whereBetween('fecha_fin', [$hoy->toDateString(), $finMes->toDateString()])
            ->whereIn('estado', ['pendiente', 'aprobado'])
            ->orderBy('fecha_fin')
            ->get()
            ->map(function (Ausencia $aus) use ($hoy) {
                $dias = $hoy->diffInDays(Carbon::parse($aus->fecha_fin), false);
                return [
                    'empleado'    => "{$aus->empleado?->apellido}, {$aus->empleado?->nombre}",
                    'sector'      => $aus->empleado?->sector?->nombre ?? '—',
                    'tipo'        => $aus->tipoLabel,
                    'tipo_key'    => $aus->tipo,
                    'fecha_fin'   => Carbon::parse($aus->fecha_fin)->locale('es')->isoFormat('ddd D/MM'),
                    'dias'        => $dias,
                    'estado'      => $aus->estado,
                    'ausencia_id' => $aus->id,
                ];
            })
            ->toArray();
    }
}
