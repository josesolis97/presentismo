<?php

namespace App\Models;

use App\Models\Objetivo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramacionTurno extends Model
{
    use HasFactory;
    protected $table = 'programacion_turnos';

    protected $fillable = [
        'empleado_id',
        'turno_id',
        'objetivo_id',
        'fecha',
        'observacion',
        'estado',
        'user_id',
    ];

    protected $casts = [
        'fecha' => 'date',
    ];

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class, 'turno_id');
    }

    public function objetivo(): BelongsTo
    {
        return $this->belongsTo(Objetivo::class, 'objetivo_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    public function scopePendientes(Builder $query): Builder
    {
        return $query->where('estado', 'programado');
    }

    public function scopeAplicados(Builder $query): Builder
    {
        return $query->where('estado', 'aplicado');
    }
}
