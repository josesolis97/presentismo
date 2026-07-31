<?php

namespace App\Filament\Resources\ProgramacionTurnoResource\Pages;

use App\Filament\Resources\ProgramacionTurnoResource;
use App\Models\ProgramacionTurno;
use App\Models\Turno;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;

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
        $turno   = Turno::find($data['turno_id']);
        $overlap = null;

        DB::transaction(function () use ($data, $turno, &$overlap) {
            $overlap = ProgramacionTurno::findOverlap(
                empleadoId:  $data['empleado_id'],
                fecha:       $data['fecha'],
                horaEntrada: $turno?->hora_entrada,
                horaSalida:  $turno?->hora_salida,
                lock:        true,
            );
        });

        if ($overlap) {
            $t = $overlap->turno;
            Notification::make()
                ->danger()
                ->title('Superposición de horario')
                ->body("El empleado ya tiene \"{$t?->nombre}\" ({$t?->hora_entrada} - {$t?->hora_salida}) en esa fecha y el horario se superpone.")
                ->persistent()
                ->send();

            $this->halt();
        }

        return parent::handleRecordCreation($data);
    }
}
