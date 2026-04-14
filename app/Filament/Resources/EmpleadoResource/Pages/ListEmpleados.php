<?php

namespace App\Filament\Resources\EmpleadoResource\Pages;

use App\Filament\Resources\EmpleadoResource;
use App\Imports\PersonalImport;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListEmpleados extends ListRecords
{
    protected static string $resource = EmpleadoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nuevo Empleado'),

            Action::make('importar_excel')
                ->label('Importar Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->modalHeading('Importar Personal desde Excel')
                ->modalDescription('Suba el archivo PERSONAL.xlsx. Se crearán o actualizarán empleados por legajo. Los sectores, categorías y objetivos se crean automáticamente si no existen.')
                ->modalWidth('lg')
                ->form([
                    FileUpload::make('archivo')
                        ->label('Archivo Excel (.xlsx)')
                        ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel'])
                        ->required()
                        ->disk('local')
                        ->directory('imports')
                        ->maxSize(10240),
                ])
                ->action(function (array $data): void {
                    $ruta    = storage_path('app/private/imports/' . $data['archivo']);
                    $import  = new PersonalImport();

                    $import->import($ruta);

                    $msg = "✓ Importados: {$import->importados} | Actualizados: {$import->actualizados}";

                    if (count($import->errores) > 0) {
                        $erroresStr = implode("\n", array_slice($import->errores, 0, 10));
                        Notification::make()
                            ->warning()
                            ->title($msg)
                            ->body("Errores encontrados:\n" . $erroresStr)
                            ->persistent()
                            ->send();
                    } else {
                        Notification::make()
                            ->success()
                            ->title('Importación completada')
                            ->body($msg)
                            ->send();
                    }

                    // Limpiar el archivo temporal
                    @unlink($ruta);
                }),
        ];
    }

    public function getTabs(): array
    {
        return [
            'todos' => Tab::make('Todos'),
            'activos' => Tab::make('Activos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('activo', true))
                ->badge(fn () => \App\Models\Empleado::where('activo', true)->count()),
            'bajas' => Tab::make('Dados de Baja')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('activo', false))
                ->badge(fn () => \App\Models\Empleado::where('activo', false)->count()),
        ];
    }
}
