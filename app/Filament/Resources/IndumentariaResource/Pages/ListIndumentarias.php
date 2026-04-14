<?php

namespace App\Filament\Resources\IndumentariaResource\Pages;

use App\Filament\Resources\IndumentariaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListIndumentarias extends ListRecords
{
    protected static string $resource = IndumentariaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
