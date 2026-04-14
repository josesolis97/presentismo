<?php

namespace App\Filament\Resources\FichadaResource\Pages;

use App\Filament\Resources\FichadaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFichada extends CreateRecord
{
    protected static string $resource = FichadaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
