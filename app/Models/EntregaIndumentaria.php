<?php

namespace App\Models;

use App\Enums\EstadoEntregaIndumentaria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EntregaIndumentaria extends Model
{
    protected $table = 'entregas_indumentaria';

    protected $fillable = [
        'indumentaria_id',
        'empleado_id',
        'entregado_por',
        'cantidad',
        'fecha_entrega',
        'con_devolucion',
        'fecha_devolucion_esperada',
        'estado',
        'observaciones',
    ];

    protected $casts = [
        'fecha_entrega'             => 'date',
        'fecha_devolucion_esperada' => 'date',
        'con_devolucion'            => 'boolean',
        'estado'                    => EstadoEntregaIndumentaria::class,
        'cantidad'                  => 'integer',
    ];

    public function indumentaria(): BelongsTo
    {
        return $this->belongsTo(Indumentaria::class, 'indumentaria_id');
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    public function entregadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entregado_por');
    }

    public function devoluciones(): HasMany
    {
        return $this->hasMany(DevolucionIndumentaria::class, 'entrega_id');
    }
}
