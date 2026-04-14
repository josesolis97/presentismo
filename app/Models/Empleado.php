<?php

namespace App\Models;

use App\Enums\EstadoCivil;
use App\Enums\ModalidadContratacion;
use App\Enums\MotivoBaja;
use App\Enums\Sexo;
use App\Enums\TipoCuenta;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empleado extends Model
{
    protected $table = 'empleados';

    // La tabla original usa camelCase para timestamps
    const CREATED_AT = 'createdAt';
    const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'legajo', 'nombre', 'apellido', 'dni', 'activo',
        'sectorId', 'cargoId', 'turnoId', 'objetivoId', 'convenio_id',
        // Fechas
        'fechaIngreso', 'fechaBaja', 'fechaNacimiento',
        // Datos personales
        'cuil', 'sexo', 'estadoCivil', 'lugarNacimiento', 'nacionalidad',
        'cedulaIdentidad', 'modalidadContratacion', 'motivoBaja', 'motivoBajaDetalle',
        // Contacto
        'celular', 'telefono',
        // Domicilio
        'provincia', 'partido', 'localidad', 'barrio',
        'calle', 'numero', 'piso', 'departamento',
        'entreCalle', 'yCalle', 'codigoPostal',
        // Datos bancarios
        'banco', 'tipoCuenta', 'numeroCuenta', 'dvCuenta',
        'sucursal', 'dvSucursal', 'sufijoCuenta', 'cbu', 'opcionHaberes',
    ];

    protected $casts = [
        'fechaIngreso'    => 'date',
        'fechaBaja'       => 'date',
        'fechaNacimiento' => 'date',
        'activo'          => 'boolean',
        'sexo'            => Sexo::class,
        'estadoCivil'     => EstadoCivil::class,
        'modalidadContratacion' => ModalidadContratacion::class,
        'tipoCuenta'      => TipoCuenta::class,
        'motivoBaja'      => MotivoBaja::class,
    ];

    // Relaciones
    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class, 'sectorId');
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class, 'cargoId');
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class, 'turnoId');
    }

    /** Objetivo principal (campo legado, usado en reportes e imports) */
    public function objetivo(): BelongsTo
    {
        return $this->belongsTo(Objetivo::class, 'objetivoId');
    }

    /** Todos los objetivos asignados al empleado (many-to-many) */
    public function objetivos(): BelongsToMany
    {
        return $this->belongsToMany(Objetivo::class, 'empleado_objetivo');
    }

    public function convenio(): BelongsTo
    {
        return $this->belongsTo(Convenio::class, 'convenio_id');
    }

    /** Convenio efectivo: el propio del empleado o el del objetivo */
    public function getConvenioEfectivoAttribute(): ?Convenio
    {
        return $this->convenio ?? $this->objetivo?->convenio;
    }

    public function fichadas(): HasMany
    {
        return $this->hasMany(Fichada::class, 'empleado_id');
    }

    public function entregas(): HasMany
    {
        return $this->hasMany(EntregaIndumentaria::class, 'empleado_id');
    }

    public function programaciones(): HasMany
    {
        return $this->hasMany(ProgramacionTurno::class, 'empleado_id');
    }

    // Accessors
    public function getNombreCompletoAttribute(): string
    {
        return strtoupper($this->apellido) . ', ' . $this->nombre;
    }

    public function getEdadAttribute(): ?int
    {
        return $this->fechaNacimiento?->age;
    }

    /** Evita que un string vacío rompa el cast del enum */
    protected function motivoBaja(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => ($value === '' ? null : $value),
        );
    }
}
