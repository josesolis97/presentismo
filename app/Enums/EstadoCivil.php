<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum EstadoCivil: string implements HasLabel
{
    case Soltero            = 'Soltero';
    case Casado             = 'Casado';
    case Divorciado         = 'Divorciado';
    case Viudo              = 'Viudo';
    case Separado           = 'Separado';
    case UnionConvivencial  = 'Union_Convivencial';

    public function getLabel(): ?string
    {
        return match($this) {
            self::Soltero           => 'Soltero/a',
            self::Casado            => 'Casado/a',
            self::Divorciado        => 'Divorciado/a',
            self::Viudo             => 'Viudo/a',
            self::Separado          => 'Separado/a',
            self::UnionConvivencial => 'Unión Convivencial',
        };
    }
}
