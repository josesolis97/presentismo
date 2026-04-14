<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TipoCuenta: string implements HasLabel
{
    case CajaDeAhorro      = 'Caja_de_Ahorro';
    case CuentaCorriente   = 'Cuenta_Corriente';

    public function getLabel(): ?string
    {
        return match($this) {
            self::CajaDeAhorro    => 'Caja de Ahorro',
            self::CuentaCorriente => 'Cuenta Corriente',
        };
    }
}
