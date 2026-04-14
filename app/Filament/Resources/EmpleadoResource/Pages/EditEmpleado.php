<?php

namespace App\Filament\Resources\EmpleadoResource\Pages;

use App\Filament\Resources\EmpleadoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEmpleado extends EditRecord
{
    protected static string $resource = EmpleadoResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterSave(): void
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
