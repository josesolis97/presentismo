<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\ElementoObjetivo;

class Objetivo extends Model
{
    use HasFactory;
    protected $table = 'objetivos';

    protected $fillable = [
        'convenio_id',
        'codigoObjetivo',
        'codigoH',
        'nombre',
        'empresa',
        'direccion',
        'entreCalles',
        'barrio',
        'partido',
        'localidad',
        'provincia',
        'codigoPostal',
        'telefonos',
        'seccion',
        'zonaDGI',
        'fechaInicio',
        'fechaFin',
        'observaciones',
    ];

    protected $casts = [
        'fechaInicio' => 'date',
        'fechaFin'    => 'date',
    ];

    public function convenio(): BelongsTo
    {
        return $this->belongsTo(Convenio::class, 'convenio_id');
    }

    /** Empleados con este objetivo como principal (legado) */
    public function empleadosPrincipales(): HasMany
    {
        return $this->hasMany(Empleado::class, 'objetivoId');
    }

    /** Todos los empleados asignados a este objetivo (many-to-many) */
    public function empleados(): BelongsToMany
    {
        return $this->belongsToMany(Empleado::class, 'empleado_objetivo');
    }

    /** Elementos/recursos asignados a este objetivo */
    public function elementos(): HasMany
    {
        return $this->hasMany(ElementoObjetivo::class, 'objetivo_id');
    }
}
