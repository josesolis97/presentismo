<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReglaHoraExtra extends Model
{
    protected $table = 'reglas_horas_extras';

    protected $fillable = [
        'convenio_id',
        'nombre',
        'tipo_dia',
        'franja',
        'base_calculo',
        'horas_umbral',
        'porcentaje_recargo',
        'estados_fichada',
        'orden',
        'activo',
    ];

    protected $casts = [
        'horas_umbral'       => 'float',
        'porcentaje_recargo' => 'float',
        'estados_fichada'    => 'array',
        'activo'             => 'boolean',
    ];

    public function convenio(): BelongsTo
    {
        return $this->belongsTo(Convenio::class, 'convenio_id');
    }
}
