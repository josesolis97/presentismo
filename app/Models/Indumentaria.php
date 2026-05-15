<?php

namespace App\Models;

use App\Enums\CategoriaIndumentaria;
use App\Enums\CondicionIndumentaria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Indumentaria extends Model
{
    protected $table = 'indumentarias';

    protected $fillable = [
        'nombre',
        'descripcion',
        'categoria',
        'condicion',
        'talla',
        'foto',
        'stock_actual',
        'stock_minimo',
        'activo',
    ];

    protected $casts = [
        'categoria'    => CategoriaIndumentaria::class,
        'condicion'    => CondicionIndumentaria::class,
        'activo'       => 'boolean',
        'stock_actual' => 'integer',
        'stock_minimo' => 'integer',
    ];

    public function entregas(): HasMany
    {
        return $this->hasMany(EntregaIndumentaria::class, 'indumentaria_id');
    }

    public function getNombreCompletoAttribute(): string
    {
        $talla = $this->talla ? " (T: {$this->talla})" : '';
        return $this->nombre . $talla;
    }
}
