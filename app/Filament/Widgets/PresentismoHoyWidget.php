<?php

namespace App\Filament\Widgets;

use App\Enums\EstadoFichada;
use App\Models\Ausencia;
use App\Models\Empleado;
use App\Models\Fichada;
use App\Models\ProgramacionTurno;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PresentismoHoyWidget extends BaseWidget
{
    protected static ?int $sort = 1;
    protected ?string $heading = 'Presentismo del Día';
    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $hoy          = today();
        $fechaStr     = $hoy->toDateString();
        $totalActivos = Empleado::where('activo', true)->count();
        $urlDashboard = '/admin/dashboard-presentismo-page?fecha=' . $fechaStr;

        $estadosPresencia = [
            EstadoFichada::Normal->value, EstadoFichada::Extra->value,
            EstadoFichada::FrancoTrab->value,
            EstadoFichada::UPSRADiurna->value, EstadoFichada::UPSRANocturna->value,
        ];
        $estadosAusenciaFichada = [
            EstadoFichada::Enfermo->value,
            EstadoFichada::Accidente->value,
            EstadoFichada::Suspension->value,
        ];
        $estadosLicenciaFichada = [
            EstadoFichada::Vacaciones->value, EstadoFichada::Licencia->value,
            EstadoFichada::LicSinGoce->value, EstadoFichada::ART->value,
            EstadoFichada::ACA->value, EstadoFichada::ASA->value,
        ];

        // ── Desde Fichada ──────────────────────────────────────────────
        $presentes         = Fichada::whereDate('fecha', $hoy)->whereIn('estado', $estadosPresencia)->count();
        $extras            = Fichada::whereDate('fecha', $hoy)->where('estado', EstadoFichada::Extra->value)->count();
        $ausenciasFichadas = Fichada::whereDate('fecha', $hoy)->whereIn('estado', $estadosAusenciaFichada)->count();
        $licenciasFichadas = Fichada::whereDate('fecha', $hoy)->whereIn('estado', $estadosLicenciaFichada)->count();

        $empleadosConFichada = Fichada::whereDate('fecha', $hoy)
            ->pluck('empleado_id')
            ->unique();

        // ── Desde Ausencia (rango que cubre hoy, aprobadas) ───────────
        $ausenciasQuery = Ausencia::where('fecha_inicio', '<=', $hoy->toDateString())
            ->where('fecha_fin', '>=', $hoy->toDateString())
            ->where('estado', 'aprobado');

        $empleadosConAusencia = (clone $ausenciasQuery)->pluck('empleado_id')->unique();

        // Solo empleados SIN fichada para no duplicar
        $tiposLicencia = ['vacaciones', 'maternidad', 'otro'];
        $tiposAusencia = ['licencia_medica', 'ausencia_injustificada'];

        $licenciasAusencia = (clone $ausenciasQuery)
            ->whereIn('tipo', $tiposLicencia)
            ->whereNotIn('empleado_id', $empleadosConFichada)
            ->count();

        $ausenciasAusencia = (clone $ausenciasQuery)
            ->whereIn('tipo', $tiposAusencia)
            ->whereNotIn('empleado_id', $empleadosConFichada)
            ->count();

        $licencias = $licenciasFichadas + $licenciasAusencia;
        $ausencias = $ausenciasFichadas + $ausenciasAusencia;

        // ── Empleados ya contabilizados (fichada o ausencia) ───────────
        $contabilizados = $empleadosConFichada->merge($empleadosConAusencia)->unique();

        // ── Programados hoy sin fichar (hora de entrada aún no llegó) ──
        $programadosHoy = ProgramacionTurno::where('fecha', $hoy->toDateString())
            ->where('estado', 'programado')
            ->whereNotIn('empleado_id', $contabilizados)
            ->whereHas('turno', fn ($q) => $q->where('tipo_turno', '!=', 'franco')->orWhereNull('tipo_turno'))
            ->count();

        // ── Francos programados (programado o ya aplicado sin fichada) ─
        $francosProgramados = ProgramacionTurno::where('fecha', $hoy->toDateString())
            ->whereIn('estado', ['programado', 'aplicado'])
            ->whereNotIn('empleado_id', $contabilizados)
            ->whereHas('turno', fn ($q) => $q->where('tipo_turno', 'franco'))
            ->count();

        // ── Empleados sin ningún registro ni programación ─────────────
        $empleadosConProg = ProgramacionTurno::where('fecha', $hoy->toDateString())
            ->where('estado', '!=', 'cancelado')
            ->pluck('empleado_id')
            ->unique();

        $sinRegistro = Empleado::where('activo', true)
            ->whereNotIn('id', $contabilizados->merge($empleadosConProg)->unique())
            ->with('turno')
            ->get();

        $autoFrancos = $sinRegistro->filter(fn ($e) => $e->turno?->tipo_turno === 'franco')->count();
        $sinTurno    = $sinRegistro->count() - $autoFrancos;
        $francosHoy  = $francosProgramados + $autoFrancos;

        $porcentaje = $totalActivos > 0
            ? round($presentes / $totalActivos * 100, 1)
            : 0;

        return [
            Stat::make('Presentes Hoy', $presentes)
                ->description("de {$totalActivos} empleados activos")
                ->descriptionIcon('heroicon-o-check-circle')
                ->color('success')
                ->chart([max(0, $presentes - 2), max(0, $presentes - 1), $presentes])
                ->url($urlDashboard . '&filtro=presente'),

            Stat::make('Horas Extra', $extras)
                ->description('con horario extra hoy')
                ->descriptionIcon('heroicon-o-clock')
                ->color('warning')
                ->url($urlDashboard . '&filtro=presente'),

            Stat::make('Ausencias', $ausencias)
                ->description('enfermedad / accidente / suspensión')
                ->descriptionIcon('heroicon-o-x-circle')
                ->color('danger')
                ->url($urlDashboard . '&filtro=ausente'),

            Stat::make('Licencias', $licencias)
                ->description('vacaciones / licencias / ART')
                ->descriptionIcon('heroicon-o-document-text')
                ->color('info')
                ->url($urlDashboard . '&filtro=vacaciones'),

            Stat::make('Con Turno / Sin Fichar', $programadosHoy)
                ->description('turno programado, aún no ficharon')
                ->descriptionIcon('heroicon-o-calendar')
                ->color('warning')
                ->url($urlDashboard . '&filtro=sin_fichar'),

            Stat::make('Franco Hoy', $francosHoy)
                ->description('día de franco programado')
                ->descriptionIcon('heroicon-o-moon')
                ->color('purple')
                ->url($urlDashboard . '&filtro=franco'),

            Stat::make('Sin Turno', $sinTurno)
                ->description('sin programación para hoy')
                ->descriptionIcon('heroicon-o-x-circle')
                ->color('gray')
                ->url($urlDashboard . '&filtro=sin_turno'),

            Stat::make('% Presentismo', "{$porcentaje}%")
                ->description('presentes sobre total activos')
                ->descriptionIcon('heroicon-o-chart-bar')
                ->color($porcentaje >= 90 ? 'success' : ($porcentaje >= 75 ? 'warning' : 'danger'))
                ->url('/admin/reporte-ausentismo-page'),
        ];
    }
}
