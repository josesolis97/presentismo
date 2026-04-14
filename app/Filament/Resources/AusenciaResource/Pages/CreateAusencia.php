<?php

namespace App\Filament\Resources\AusenciaResource\Pages;

use App\Filament\Resources\AusenciaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAusencia extends CreateRecord
{
    protected static string $resource = AusenciaResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();
        return $data;
    }
}
