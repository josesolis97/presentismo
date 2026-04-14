<?php

namespace App\Filament\Resources\EntregaIndumentariaResource\Pages;

use App\Filament\Resources\EntregaIndumentariaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEntregasIndumentaria extends ListRecords
{
    protected static string $resource = EntregaIndumentariaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
