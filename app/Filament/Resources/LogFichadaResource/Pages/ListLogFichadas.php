<?php

namespace App\Filament\Resources\LogFichadaResource\Pages;

use App\Filament\Resources\LogFichadaResource;
use Filament\Resources\Pages\ListRecords;

class ListLogFichadas extends ListRecords
{
    protected static string $resource = LogFichadaResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
