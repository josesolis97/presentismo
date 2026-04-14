<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogFichada extends Model
{
    public $timestamps = false;

    protected $table = 'logs_fichajes';

    protected $fillable = [
        'fichada_id',
        'empleado_id',
        'accion',
        'campo_modificado',
        'valor_anterior',
        'valor_nuevo',
        'user_id',
        'motivo',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function fichada(): BelongsTo
    {
        return $this->belongsTo(Fichada::class);
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
