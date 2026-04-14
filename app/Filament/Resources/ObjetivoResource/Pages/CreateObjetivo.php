<?php

namespace App\Filament\Resources\ObjetivoResource\Pages;

use App\Filament\Resources\ObjetivoResource;
use Filament\Resources\Pages\CreateRecord;

class CreateObjetivo extends CreateRecord
{
    protected static string $resource = ObjetivoResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
