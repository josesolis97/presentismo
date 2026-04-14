<?php

namespace App\Filament\Resources\IndumentariaResource\Pages;

use App\Filament\Resources\IndumentariaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateIndumentaria extends CreateRecord
{
    protected static string $resource = IndumentariaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
