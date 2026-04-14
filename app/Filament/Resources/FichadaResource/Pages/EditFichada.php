<?php

namespace App\Filament\Resources\FichadaResource\Pages;

use App\Filament\Resources\FichadaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFichada extends EditRecord
{
    protected static string $resource = FichadaResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
