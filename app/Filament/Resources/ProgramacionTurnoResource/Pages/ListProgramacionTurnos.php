<?php

namespace App\Filament\Resources\ProgramacionTurnoResource\Pages;

use App\Filament\Resources\ProgramacionTurnoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProgramacionTurnos extends ListRecords
{
    protected static string $resource = ProgramacionTurnoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Nueva Programación'),
        ];
    }
}
