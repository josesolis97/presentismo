<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Turno extends Model
{
    use HasFactory;
    protected $table = 'turnos';

    protected $fillable = [
        'nombre',
        'hora_entrada',
        'hora_salida',
        'tipo_turno',
        'color',
        'abreviatura',
    ];

    public function empleados(): HasMany
    {
        return $this->hasMany(Empleado::class, 'turnoId');
    }

    public function programaciones(): HasMany
    {
        return $this->hasMany(ProgramacionTurno::class, 'turno_id');
    }
}
