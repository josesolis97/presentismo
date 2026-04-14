<?php

namespace App\Filament\Resources\EntregaIndumentariaResource\Pages;

use App\Filament\Resources\EntregaIndumentariaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEntregaIndumentaria extends EditRecord
{
    protected static string $resource = EntregaIndumentariaResource::class;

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
