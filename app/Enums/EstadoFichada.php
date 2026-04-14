<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum EstadoFichada: string implements HasLabel, HasColor, HasIcon
{
    case Normal        = 'normal';
    case Extra         = 'extra';
    case Feriado       = 'feriado';
    case FrancoTrab    = 'franco_trab';
    case ACA           = 'aca';
    case ASA           = 'asa';
    case Suspension    = 'suspension';
    case Enfermo       = 'enfermo';
    case Accidente     = 'accidente';
    case ART           = 'art';
    case Vacaciones    = 'vacaciones';
    case LicSinGoce    = 'lic_sin_goce';
    case Licencia      = 'licencia';
    case UPSRADiurna   = 'upsra_diurna';
    case UPSRANocturna = 'upsra_nocturna';

    public function getLabel(): ?string
    {
        return match($this) {
            self::Normal        => 'Normales',
            self::Extra         => 'Extra',
            self::Feriado       => 'Feriado',
            self::FrancoTrab    => 'Fco. Trab.',
            self::ACA           => 'ACA',
            self::ASA           => 'ASA',
            self::Suspension    => 'Suspensión',
            self::Enfermo       => 'Enfermo',
            self::Accidente     => 'Accidente',
            self::ART           => 'ART',
            self::Vacaciones    => 'Vacaciones',
            self::LicSinGoce    => 'Lic. S/Goce',
            self::Licencia      => 'Licencias',
            self::UPSRADiurna   => 'UPSRA Diurnas',
            self::UPSRANocturna => 'UPSRA Nocturnas',
        };
    }

    public function getColor(): string|array|null
    {
        return match($this) {
            self::Normal        => 'success',
            self::Extra         => 'warning',
            self::Feriado       => 'purple',
            self::FrancoTrab    => 'amber',
            self::ACA           => 'orange',
            self::ASA           => 'cyan',
            self::Suspension    => 'danger',
            self::Enfermo       => 'rose',
            self::Accidente     => 'red',
            self::ART           => 'pink',
            self::Vacaciones    => 'teal',
            self::LicSinGoce    => 'gray',
            self::Licencia      => 'info',
            self::UPSRADiurna   => 'lime',
            self::UPSRANocturna => 'indigo',
        };
    }

    public function getIcon(): ?string
    {
        return match($this) {
            self::Normal        => 'heroicon-o-check-circle',
            self::Extra         => 'heroicon-o-clock',
            self::Feriado       => 'heroicon-o-star',
            self::FrancoTrab    => 'heroicon-o-briefcase',
            self::ACA           => 'heroicon-o-shield-check',
            self::ASA           => 'heroicon-o-user-group',
            self::Suspension    => 'heroicon-o-no-symbol',
            self::Enfermo       => 'heroicon-o-heart',
            self::Accidente     => 'heroicon-o-exclamation-triangle',
            self::ART           => 'heroicon-o-shield-exclamation',
            self::Vacaciones    => 'heroicon-o-sun',
            self::LicSinGoce    => 'heroicon-o-minus-circle',
            self::Licencia      => 'heroicon-o-document-text',
            self::UPSRADiurna   => 'heroicon-o-light-bulb',
            self::UPSRANocturna => 'heroicon-o-moon',
        };
    }

    /** Retorna true si el tipo representa presencia en el trabajo */
    public function esPresencia(): bool
    {
        return in_array($this, [
            self::Normal, self::Extra, self::FrancoTrab,
            self::Feriado, self::UPSRADiurna, self::UPSRANocturna,
        ]);
    }

    /** Retorna true si el tipo representa una ausencia */
    public function esAusencia(): bool
    {
        return ! $this->esPresencia();
    }
}
