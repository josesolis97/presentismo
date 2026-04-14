<?php

namespace App\Observers;

use App\Enums\EstadoEntregaIndumentaria;
use App\Models\EntregaIndumentaria;

class EntregaIndumentariaObserver
{
    public function creating(EntregaIndumentaria $entrega): void
    {
        // Determinar el estado según si requiere devolución
        $entrega->estado = $entrega->con_devolucion
            ? EstadoEntregaIndumentaria::PendienteDevolucion
            : EstadoEntregaIndumentaria::Definitivo;
    }

    public function created(EntregaIndumentaria $entrega): void
    {
        // Descontar del stock
        $entrega->indumentaria()->decrement('stock_actual', $entrega->cantidad);
    }

    public function deleted(EntregaIndumentaria $entrega): void
    {
        // Si se elimina una entrega pendiente de devolución, devolver el stock
        if ($entrega->estado === EstadoEntregaIndumentaria::PendienteDevolucion) {
            $entrega->indumentaria()->increment('stock_actual', $entrega->cantidad);
        }
    }
}
