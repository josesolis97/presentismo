<?php

namespace App\Filament\Resources\FichadaResource\Pages;

use App\Enums\EstadoFichada;
use App\Filament\Resources\FichadaResource;
use App\Models\Fichada;
use Filament\Actions\CreateAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListFichadas extends ListRecords
{
    protected static string $resource = FichadaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Registrar Asistencia'),
        ];
    }

    public function getTabs(): array
    {
        $hoy = today()->toDateString();

        return [
            'hoy' => Tab::make('Hoy')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('estado_registro', 'activo')
                    ->whereDate('fecha', $hoy))
                ->badge(fn () => Fichada::where('estado_registro', 'activo')->whereDate('fecha', $hoy)->count()),

            'semana' => Tab::make('Esta Semana')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('estado_registro', 'activo')
                    ->whereBetween('fecha', [today()->startOfWeek(), today()->endOfWeek()])),

            'mes' => Tab::make('Este Mes')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('estado_registro', 'activo')
                    ->whereBetween('fecha', [today()->startOfMonth(), today()->endOfMonth()])),

            'todos' => Tab::make('Todos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('estado_registro', 'activo')),

            'historial' => Tab::make('Historial Correcciones')
                ->icon('heroicon-o-clock')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('estado_registro', ['corregido', 'anulado']))
                ->badge(fn () => Fichada::whereIn('estado_registro', ['corregido', 'anulado'])->count())
                ->badgeColor('warning'),
        ];
    }
}
