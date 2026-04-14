<?php

namespace App\Filament\Resources\EmpleadoResource\Pages;

use App\Filament\Resources\EmpleadoResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEmpleado extends CreateRecord
{
    protected static string $resource = EmpleadoResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterCreate(): void
    {
        $this->syncObjetivoPrincipal();
    }

    private function syncObjetivoPrincipal(): void
    {
        $record = $this->getRecord();
        $primero = $record->objetivos()->orderBy('empleado_objetivo.empleado_id')->first();
        $record->updateQuietly(['objetivoId' => $primero?->id]);
    }
}
