<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ausencia extends Model
{
    protected $table = 'ausencias';

    protected $fillable = [
        'empleado_id',
        'tipo',
        'fecha_inicio',
        'fecha_fin',
        'dias',
        'motivo',
        'observaciones',
        'estado',
        'archivos',
        'user_id',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin'    => 'date',
        'archivos'     => 'array',
    ];

    /* ── Relaciones ─────────────────────────────────── */

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    /* ── Catálogos estáticos ────────────────────────── */

    public static function tipos(): array
    {
        return [
            'vacaciones'             => 'Vacaciones',
            'licencia_medica'        => 'Licencia Médica',
            'art'                    => 'ART (Accidente de Trabajo)',
            'licencia_con_goce'      => 'Licencia con Goce de Sueldo',
            'licencia_sin_goce'      => 'Licencia sin Goce de Sueldo',
            'ausencia_justificada'   => 'Ausencia Justificada',
            'ausencia_injustificada' => 'Ausencia Injustificada',
            'permiso'                => 'Permiso',
            'duelo'                  => 'Duelo',
            'maternidad'             => 'Maternidad',
            'paternidad'             => 'Paternidad (art. 158 LCT)',
            'matrimonio'             => 'Matrimonio (art. 158 LCT)',
            'examen'                 => 'Examen / Estudio (art. 158 LCT)',
            'mudanza'                => 'Mudanza',
            'otro'                   => 'Otro',
        ];
    }

    public static function estados(): array
    {
        return [
            'pendiente' => 'Pendiente',
            'aprobado'  => 'Aprobado',
            'rechazado' => 'Rechazado',
        ];
    }

    /* ── Accessors ──────────────────────────────────── */

    public function getTipoLabelAttribute(): string
    {
        return self::tipos()[$this->tipo] ?? $this->tipo;
    }

    public function getDiasCalculadosAttribute(): int
    {
        if (! $this->fecha_inicio || ! $this->fecha_fin) return 0;
        return (int) $this->fecha_inicio->diffInDays($this->fecha_fin) + 1;
    }

    /* ── Scopes ─────────────────────────────────────── */

    public function scopePendiente($query)   { return $query->where('estado', 'pendiente'); }
    public function scopeAprobado($query)    { return $query->where('estado', 'aprobado'); }
}
