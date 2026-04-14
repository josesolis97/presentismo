<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum EstadoEntregaIndumentaria: string implements HasLabel, HasColor, HasIcon
{
    case PendienteDevolucion = 'pendiente_devolucion';
    case Devuelto            = 'devuelto';
    case Definitivo          = 'definitivo';

    public function getLabel(): ?string
    {
        return match($this) {
            self::PendienteDevolucion => 'Pendiente Devolución',
            self::Devuelto            => 'Devuelto',
            self::Definitivo          => 'Sin devolución',
        };
    }

    public function getColor(): string|array|null
    {
        return match($this) {
            self::PendienteDevolucion => 'warning',
            self::Devuelto            => 'success',
            self::Definitivo          => 'gray',
        };
    }

    public function getIcon(): ?string
    {
        return match($this) {
            self::PendienteDevolucion => 'heroicon-o-clock',
            self::Devuelto            => 'heroicon-o-check-circle',
            self::Definitivo          => 'heroicon-o-gift',
        };
    }
}
