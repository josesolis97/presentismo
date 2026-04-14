<?php

namespace App\Filament\Widgets;

use App\Enums\EstadoFichada;
use App\Models\Empleado;
use App\Models\Fichada;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PresentismoHoyWidget extends BaseWidget
{
    protected static ?int $sort = 1;
    protected ?string $heading = 'Presentismo del Día';
    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $hoy           = today();
        $totalActivos  = Empleado::where('activo', true)->count();
        // Presencia: Normal + Extra + Fco.Trab + UPSRA
        $presencias = [
            EstadoFichada::Normal->value, EstadoFichada::Extra->value,
            EstadoFichada::FrancoTrab->value,
            EstadoFichada::UPSRADiurna->value, EstadoFichada::UPSRANocturna->value,
        ];
        // Ausencias justificadas
        $ausenciasJust = [
            EstadoFichada::Vacaciones->value, EstadoFichada::Licencia->value,
            EstadoFichada::LicSinGoce->value, EstadoFichada::ART->value,
            EstadoFichada::ACA->value, EstadoFichada::ASA->value,
        ];

        $presentes     = Fichada::whereDate('fecha', $hoy)->whereIn('estado', $presencias)->count();
        $extras        = Fichada::whereDate('fecha', $hoy)->where('estado', EstadoFichada::Extra->value)->count();
        $ausencias     = Fichada::whereDate('fecha', $hoy)
                            ->whereIn('estado', [
                                EstadoFichada::Enfermo->value,
                                EstadoFichada::Accidente->value,
                                EstadoFichada::Suspension->value,
                            ])->count();
        $licencias     = Fichada::whereDate('fecha', $hoy)->whereIn('estado', $ausenciasJust)->count();
        $sinRegistro   = $totalActivos - Fichada::whereDate('fecha', $hoy)->count();

        $porcentaje = $totalActivos > 0
            ? round($presentes / $totalActivos * 100, 1)
            : 0;

        return [
            Stat::make('Presentes Hoy', $presentes)
                ->description("de {$totalActivos} empleados activos")
                ->descriptionIcon('heroicon-o-check-circle')
                ->color('success')
                ->chart([max(0, $presentes - 2), max(0, $presentes - 1), $presentes]),

            Stat::make('Horas Extra', $extras)
                ->description('con horario extra hoy')
                ->descriptionIcon('heroicon-o-clock')
                ->color('warning'),

            Stat::make('Ausencias', $ausencias)
                ->description('enfermedad / accidente / suspensión')
                ->descriptionIcon('heroicon-o-x-circle')
                ->color('danger'),

            Stat::make('Licencias', $licencias)
                ->description('vacaciones / licencias / ART')
                ->descriptionIcon('heroicon-o-document-text')
                ->color('info'),

            Stat::make('Sin Registrar', max(0, $sinRegistro))
                ->description('aún no ficharon')
                ->descriptionIcon('heroicon-o-question-mark-circle')
                ->color('gray'),

            Stat::make('% Presentismo', "{$porcentaje}%")
                ->description('presentes sobre total activos')
                ->descriptionIcon('heroicon-o-chart-bar')
                ->color($porcentaje >= 90 ? 'success' : ($porcentaje >= 75 ? 'warning' : 'danger')),
        ];
    }
}
