<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum ModalidadContratacion: string implements HasLabel, HasColor
{
    case Efectivo    = 'Efectivo';
    case Contratado  = 'Contratado';
    case Pasante     = 'Pasante';
    case Temporario  = 'Temporario';
    case PlantaPermanente = 'Planta_Permanente';

    public function getLabel(): ?string
    {
        return match($this) {
            self::Efectivo        => 'Efectivo',
            self::Contratado      => 'Contratado',
            self::Pasante         => 'Pasante',
            self::Temporario      => 'Temporario',
            self::PlantaPermanente => 'Planta Permanente',
        };
    }

    public function getColor(): string|array|null
    {
        return match($this) {
            self::Efectivo        => 'success',
            self::Contratado      => 'warning',
            self::Pasante         => 'info',
            self::Temporario      => 'gray',
            self::PlantaPermanente => 'primary',
        };
    }
}
