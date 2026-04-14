<?php

namespace App\Observers;

use App\Enums\EstadoEntregaIndumentaria;
use App\Models\DevolucionIndumentaria;

class DevolucionIndumentariaObserver
{
    public function created(DevolucionIndumentaria $devolucion): void
    {
        $entrega = $devolucion->entrega;

        // Reponer stock
        $entrega->indumentaria()->increment('stock_actual', $devolucion->cantidad);

        // Marcar la entrega como devuelta
        $entrega->update(['estado' => EstadoEntregaIndumentaria::Devuelto]);
    }
}
