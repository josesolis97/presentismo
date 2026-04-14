<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum CategoriaIndumentaria: string implements HasLabel, HasColor, HasIcon
{
    case Ropa      = 'ropa';
    case Calzado   = 'calzado';
    case Accesorio = 'accesorio';
    case Equipo    = 'equipo';
    case Otro      = 'otro';

    public function getLabel(): ?string
    {
        return match($this) {
            self::Ropa      => 'Ropa',
            self::Calzado   => 'Calzado',
            self::Accesorio => 'Accesorio',
            self::Equipo    => 'Equipo',
            self::Otro      => 'Otro',
        };
    }

    public function getColor(): string|array|null
    {
        return match($this) {
            self::Ropa      => 'blue',
            self::Calzado   => 'amber',
            self::Accesorio => 'purple',
            self::Equipo    => 'gray',
            self::Otro      => 'zinc',
        };
    }

    public function getIcon(): ?string
    {
        return match($this) {
            self::Ropa      => 'heroicon-o-user',
            self::Calzado   => 'heroicon-o-shopping-bag',
            self::Accesorio => 'heroicon-o-sparkles',
            self::Equipo    => 'heroicon-o-wrench-screwdriver',
            self::Otro      => 'heroicon-o-ellipsis-horizontal-circle',
        };
    }
}
