<?php

namespace App\Support;

use App\Models\Pago;
use App\Models\Pedido;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;

/** Comprobante de pago en línea (PDF) de un pedido pagado con PayPal. */
class Comprobante
{
    /**
     * Devuelve el pago del pedido si el usuario puede verlo: el cliente que
     * compró o el personal con permiso de ver pedidos. Si no, responde 404
     * (no revela si el pedido existe).
     */
    public static function autorizar(?User $usuario, Pedido $pedido): Pago
    {
        $pago = $pedido->pago()->first();

        abort_unless($pago && $usuario && (
            $pago->user_id === $usuario->id || (! $usuario->esCliente() && $usuario->can('pedidos.ver'))
        ), 404);

        return $pago;
    }

    public static function pdf(Pago $pago)
    {
        $pago->loadMissing('pedido.cliente', 'pedido.detalles.producto', 'comprador');

        return Pdf::loadView('pdf.comprobante', ['pago' => $pago, 'pedido' => $pago->pedido])->setPaper('letter');
    }
}
