<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CierreMensual extends Model
{
    protected $table = 'cierres_mensuales';

    protected $fillable = [
        'anio',
        'mes',
        'estado',
        'cerrado_por_id',
        'cerrado_at',
        'reabierto_por_id',
        'reabierto_at',
        'observacion',
        'resumen',
    ];

    protected $casts = [
        'anio'         => 'integer',
        'mes'          => 'integer',
        'cerrado_at'   => 'datetime',
        'reabierto_at' => 'datetime',
        'resumen'      => 'array',
    ];

    public function cerradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por_id');
    }

    public function reabiertoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reabierto_por_id');
    }

    /**
     * Verifica si la fecha pertenece a un mes cerrado.
     */
    public static function esCerrado(Carbon|string $fecha): bool
    {
        $d = $fecha instanceof Carbon ? $fecha : Carbon::parse($fecha);

        return static::where('anio', $d->year)
            ->where('mes', $d->month)
            ->where('estado', 'cerrado')
            ->exists();
    }

    /**
     * Retorna el nombre del mes en español.
     */
    public function getNombreMesAttribute(): string
    {
        $meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
                  'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
        return $meses[$this->mes] ?? '';
    }
}
