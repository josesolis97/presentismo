<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Convenio extends Model
{
    protected $table = 'convenios';

    protected $fillable = [
        'nombre',
        'descripcion',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function reglas(): HasMany
    {
        return $this->hasMany(ReglaHoraExtra::class, 'convenio_id')->orderBy('orden');
    }

    public function empleados(): HasMany
    {
        return $this->hasMany(Empleado::class, 'convenio_id');
    }

    public function objetivos(): HasMany
    {
        return $this->hasMany(Objetivo::class, 'convenio_id');
    }

    public function reglasActivas(): HasMany
    {
        return $this->reglas()->where('activo', true);
    }
}
