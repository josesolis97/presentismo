<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Feriado extends Model
{
    protected $table = 'feriados';

    protected $fillable = [
        'fecha',
        'nombre',
        'tipo',
        'es_trasladable',
        'fecha_original',
        'ley_decreto',
        'aplica_pago_extra',
        'activo',
    ];

    protected $casts = [
        'fecha'            => 'date',
        'fecha_original'   => 'date',
        'es_trasladable'   => 'boolean',
        'aplica_pago_extra'=> 'boolean',
        'activo'           => 'boolean',
    ];

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function getTipoLabelAttribute(): string
    {
        return match ($this->tipo) {
            'nacional_inamovible'  => 'Nacional Inamovible',
            'nacional_trasladable' => 'Nacional Trasladable',
            'no_laborable'         => 'No Laborable',
            'puente'               => 'Puente',
            'turistico'            => 'Turístico',
            'provincial'           => 'Provincial',
            default                => $this->tipo,
        };
    }
}
