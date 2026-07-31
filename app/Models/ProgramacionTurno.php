<?php

namespace App\Models;

use App\Models\Objetivo;
use Carbon\Carbon;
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
        'hora_entrada_custom',
        'hora_salida_custom',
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

    /**
     * Returns the first existing programacion that overlaps with the given time range,
     * or null if the slot is free.
     *
     * For turnos without defined hours (e.g. franco), any existing non-cancelled
     * programacion on that date is considered a conflict.
     */
    public static function findOverlap(
        int $empleadoId,
        string $fecha,
        ?string $horaEntrada,
        ?string $horaSalida,
        ?int $excludeId = null,
        bool $lock = false
    ): ?self {
        $existing = self::where('empleado_id', $empleadoId)
            ->where('fecha', $fecha)
            ->where('estado', '!=', 'cancelado')
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->with('turno')
            ->get();

        foreach ($existing as $prog) {
            $existHoraEntrada = $prog->hora_entrada_custom ?? $prog->turno?->hora_entrada;
            $existHoraSalida  = $prog->hora_salida_custom  ?? $prog->turno?->hora_salida;

            if (! $horaEntrada || ! $horaSalida) {
                // New turno has no hours (e.g. franco) → conflicts with anything already there
                return $prog;
            }

            if (! $existHoraEntrada || ! $existHoraSalida) {
                // Existing is a franco/untimed turno → not a time conflict with a timed turno
                continue;
            }

            if (self::timeRangesOverlap($horaEntrada, $horaSalida, $existHoraEntrada, $existHoraSalida)) {
                return $prog;
            }
        }

        return null;
    }

    private static function timeRangesOverlap(
        string $e1, string $s1,
        string $e2, string $s2
    ): bool {
        $base   = '2000-01-01 ';
        $start1 = Carbon::parse($base . $e1);
        $end1   = Carbon::parse($base . $s1);
        $start2 = Carbon::parse($base . $e2);
        $end2   = Carbon::parse($base . $s2);

        if ($end1->lte($start1)) $end1->addDay();
        if ($end2->lte($start2)) $end2->addDay();

        return $start1->lt($end2) && $start2->lt($end1);
    }
}
