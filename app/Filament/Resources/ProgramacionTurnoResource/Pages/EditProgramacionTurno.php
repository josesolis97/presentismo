<?php

namespace App\Filament\Resources\ProgramacionTurnoResource\Pages;

use App\Filament\Resources\ProgramacionTurnoResource;
use App\Models\ProgramacionTurno;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditProgramacionTurno extends EditRecord
{
    protected static string $resource = ProgramacionTurnoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->requiresConfirmation(),
        ];
    }

    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        $existente = ProgramacionTurno::where('empleado_id', $data['empleado_id'])
            ->where('fecha', $data['fecha'])
            ->where('estado', '!=', 'cancelado')
            ->where('id', '!=', $record->id)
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

        if (Carbon::parse($data['fecha'])->isPast() && ($data['estado'] ?? '') === 'programado') {
            $data['estado'] = 'aplicado';
        }

        return parent::handleRecordUpdate($record, $data);
    }
}
