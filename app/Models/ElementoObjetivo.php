<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElementoObjetivo extends Model
{
    protected $table = 'elementos_objetivo';

    protected $fillable = [
        'objetivo_id',
        'nombre',
        'descripcion',
        'cantidad',
        'observaciones',
    ];

    public function objetivo(): BelongsTo
    {
        return $this->belongsTo(Objetivo::class, 'objetivo_id');
    }
}
