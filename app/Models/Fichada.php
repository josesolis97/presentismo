<?php

namespace App\Models;

use App\Enums\EstadoFichada;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fichada extends Model
{
    use HasFactory;
    protected $table = 'fichadas';

    protected $fillable = [
        'empleado_id',
        'fecha',
        'hora_entrada',
        'hora_salida',
        'estado',
        'minutos_tardanza',
        'justificado',
        'observacion',
        'estado_registro',
        'fichada_padre_id',
        'motivo_correccion',
    ];

    protected $casts = [
        'fecha'            => 'date',
        'justificado'      => 'boolean',
        'minutos_tardanza' => 'integer',
        'estado'           => EstadoFichada::class,
    ];

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    /** Registro original que esta fichada corrige */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(Fichada::class, 'fichada_padre_id');
    }

    /** Registros de corrección generados a partir de éste */
    public function correcciones(): HasMany
    {
        return $this->hasMany(Fichada::class, 'fichada_padre_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(LogFichada::class, 'fichada_id');
    }

    public function scopeActivos($query)
    {
        return $query->where('estado_registro', 'activo');
    }

    public function getHorasTrabajadasAttribute(): ?string
    {
        if (! $this->hora_entrada || ! $this->hora_salida) {
            return null;
        }

        $entrada = \Carbon\Carbon::parse($this->hora_entrada);
        $salida  = \Carbon\Carbon::parse($this->hora_salida);
        $minutos = $entrada->diffInMinutes($salida);

        return sprintf('%dh %02dmin', intdiv($minutos, 60), $minutos % 60);
    }
}
