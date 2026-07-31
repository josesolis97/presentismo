<?php

namespace App\Filament\Resources\ProgramacionTurnoResource\Pages;

use App\Filament\Resources\ProgramacionTurnoResource;
use App\Models\ProgramacionTurno;
use App\Models\Turno;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;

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
        $turno   = Turno::find($data['turno_id']);
        $overlap = null;

        DB::transaction(function () use ($data, $turno, $record, &$overlap) {
            $overlap = ProgramacionTurno::findOverlap(
                empleadoId:  $data['empleado_id'],
                fecha:       $data['fecha'],
                horaEntrada: $turno?->hora_entrada,
                horaSalida:  $turno?->hora_salida,
                excludeId:   $record->id,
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

        if (Carbon::parse($data['fecha'])->isPast() && ($data['estado'] ?? '') === 'programado') {
            $data['estado'] = 'aplicado';
        }

        return parent::handleRecordUpdate($record, $data);
    }
}
