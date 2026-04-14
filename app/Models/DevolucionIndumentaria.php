<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DevolucionIndumentaria extends Model
{
    protected $table = 'devoluciones_indumentaria';

    protected $fillable = [
        'entrega_id',
        'recibido_por',
        'cantidad',
        'fecha_devolucion',
        'observaciones',
    ];

    protected $casts = [
        'fecha_devolucion' => 'date',
        'cantidad'         => 'integer',
    ];

    public function entrega(): BelongsTo
    {
        return $this->belongsTo(EntregaIndumentaria::class, 'entrega_id');
    }

    public function recibidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recibido_por');
    }
}
