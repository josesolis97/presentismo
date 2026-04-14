<?php

namespace App\Filament\Resources\EntregaIndumentariaResource\Pages;

use App\Filament\Resources\EntregaIndumentariaResource;
use Illuminate\Support\Facades\Auth;
use Filament\Resources\Pages\CreateRecord;

class CreateEntregaIndumentaria extends CreateRecord
{
    protected static string $resource = EntregaIndumentariaResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['entregado_por'] = Auth::id();
        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return route('indumentaria.cargo', $this->record->empleado_id);
    }
}
