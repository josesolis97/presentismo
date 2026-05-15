<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum CondicionIndumentaria: string implements HasLabel, HasColor, HasIcon
{
    case Nuevo = 'nuevo';
    case Usado = 'usado';

    public function getLabel(): ?string
    {
        return match($this) {
            self::Nuevo => 'Nuevo',
            self::Usado => 'Usado',
        };
    }

    public function getColor(): string|array|null
    {
        return match($this) {
            self::Nuevo => 'success',
            self::Usado => 'warning',
        };
    }

    public function getIcon(): ?string
    {
        return match($this) {
            self::Nuevo => 'heroicon-o-sparkles',
            self::Usado => 'heroicon-o-arrow-path',
        };
    }
}
