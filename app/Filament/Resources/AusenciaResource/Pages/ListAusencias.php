<?php

namespace App\Filament\Resources\AusenciaResource\Pages;

use App\Filament\Resources\AusenciaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAusencias extends ListRecords
{
    protected static string $resource = AusenciaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
