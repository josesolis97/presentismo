<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum Sexo: string implements HasLabel, HasColor
{
    case Masculino = 'Masculino';
    case Femenino  = 'Femenino';
    case Otro      = 'Otro';

    public function getLabel(): ?string
    {
        return match($this) {
            self::Masculino => 'Masculino',
            self::Femenino  => 'Femenino',
            self::Otro      => 'Otro',
        };
    }

    public function getColor(): string|array|null
    {
        return match($this) {
            self::Masculino => 'info',
            self::Femenino  => 'danger',
            self::Otro      => 'gray',
        };
    }
}
