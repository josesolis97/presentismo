<?php

namespace App\Filament\Resources\ProgramacionTurnoResource\Pages;

use App\Filament\Resources\ProgramacionTurnoResource;
use App\Models\ProgramacionTurno;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateProgramacionTurno extends CreateRecord
{
    protected static string $resource = ProgramacionTurnoResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();
        return $data;
    }

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $existente = ProgramacionTurno::where('empleado_id', $data['empleado_id'])
            ->where('fecha', $data['fecha'])
            ->where('estado', '!=', 'cancelado')
            ->with('turno')
            ->first();

        if ($existente) {
            Notification::make()
                ->danger()
                ->title('Superposición de turno')
                ->body("Este empleado ya tiene asignado el turno \"{$existente->turno?->nombre}\" ({$existente->turno?->hora_entrada} - {$existente->turno?->hora_salida}) para esa fecha.")
                ->persistent()
                ->send();

            $this->halt();
        }

        return parent::handleRecordCreation($data);
    }
}
