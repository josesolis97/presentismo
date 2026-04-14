<?php

namespace App\Filament\Resources\IndumentariaResource\Pages;

use App\Filament\Resources\IndumentariaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditIndumentaria extends EditRecord
{
    protected static string $resource = IndumentariaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
