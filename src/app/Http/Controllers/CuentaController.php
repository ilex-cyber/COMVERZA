<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Support\Comprobante;
use Illuminate\Http\Request;

/** «Mi cuenta» del cliente: historial de compras y comprobantes de pago. */
class CuentaController extends Controller
{
    public function index(Request $request)
    {
        $compras = $request->user()->compras()
            ->with('pedido.detalles.producto')
            ->latest('updated_at')
            ->get()
            ->filter->pedido;

        return view('pages.cuenta', compact('compras'));
    }

    /** Detalle de una compra (también es la página de «gracias» al pagar). */
    public function pedido(Request $request, Pedido $pedido)
    {
        $pago = Comprobante::autorizar($request->user(), $pedido);
        $pedido->load('cliente', 'detalles.producto');

        return view('pages.checkout-gracias', compact('pedido', 'pago'));
    }

    /** Descarga el comprobante de pago en PDF. */
    public function comprobante(Request $request, Pedido $pedido)
    {
        $pago = Comprobante::autorizar($request->user(), $pedido);

        return Comprobante::pdf($pago)->download("comprobante-{$pedido->folio}.pdf");
    }
}
