<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MotivoBaja: string implements HasLabel
{
    case Renuncia            = 'Renuncia';
    case DespidoSinCausa     = 'Despido_Sin_Causa';
    case DespidoConCausa     = 'Despido_Con_Causa';
    case Jubilacion          = 'Jubilacion';
    case Fallecimiento       = 'Fallecimiento';
    case VencimientoContrato = 'Vencimiento_Contrato';
    case MutuoAcuerdo        = 'Mutuo_Acuerdo';
    case AbandonoTrabajo     = 'Abandono_Trabajo';
    case Otro                = 'Otro';

    public function getLabel(): string
    {
        return match ($this) {
            self::Renuncia            => 'Renuncia',
            self::DespidoSinCausa     => 'Despido sin causa',
            self::DespidoConCausa     => 'Despido con causa',
            self::Jubilacion          => 'Jubilación',
            self::Fallecimiento       => 'Fallecimiento',
            self::VencimientoContrato => 'Vencimiento de contrato',
            self::MutuoAcuerdo        => 'Mutuo acuerdo',
            self::AbandonoTrabajo     => 'Abandono de trabajo',
            self::Otro                => 'Otro',
        };
    }
}
