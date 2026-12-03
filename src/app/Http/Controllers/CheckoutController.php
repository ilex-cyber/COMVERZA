<?php

namespace App\Http\Controllers;

use App\Mail\ComverzaMail;
use App\Models\Bitacora;
use App\Models\Cliente;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Producto;
use App\Services\PayPal;
use App\Support\Comprobante;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Checkout público con PayPal (sandbox).
 *
 *  1. POST /checkout/orden     valida carrito + datos y crea la orden en PayPal
 *  2. El comprador aprueba el pago en la ventana de PayPal
 *  3. POST /checkout/capturar  cobra la orden y, ya pagada, registra el pedido
 *
 * Los precios siempre se toman de la base de datos, nunca del navegador.
 */
class CheckoutController extends Controller
{
    public function __construct(private PayPal $paypal) {}

    public function index(Request $request)
    {
        $usuario = $request->user();

        return view('pages.checkout', [
            'paypalModo' => $this->paypal->modo(),
            'paypalClientId' => $this->paypal->clientId(),
            'moneda' => $this->paypal->moneda(),
            'usuario' => $usuario,
            // Datos de compras anteriores para no volver a capturarlos
            'cliente' => Cliente::where('email', $usuario->email)->first(),
        ]);
    }

    /** Paso 1: crea la orden de pago. */
    public function crearOrden(Request $request): JsonResponse
    {
        $request->validate([
            'nombre' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[\pL\s\.]+$/u'],
            'empresa' => ['nullable', 'string', 'max:150'],
            'telefono' => ['required', 'digits:10'],
            'ciudad' => ['nullable', 'string', 'max:80'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.producto_id' => ['required', 'integer', 'distinct', Rule::exists('productos', 'id')->where('activo', true)],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:999'],
        ], [
            'nombre.regex' => 'El nombre solo puede contener letras y espacios.',
            'telefono.digits' => 'El teléfono debe tener 10 dígitos.',
            'items.required' => 'Tu carrito está vacío.',
            'items.*.producto_id.exists' => 'Un producto de tu carrito ya no está disponible.',
        ]);
        // El correo siempre es el de la cuenta con la que se inició sesión
        $cliente = $request->only(['nombre', 'empresa', 'telefono', 'ciudad']) + ['email' => $request->user()->email];

        [$items, $subtotal, $iva, $total] = $this->calcular($request);

        $referencia = 'CVW-'.Str::upper(Str::random(10));
        try {
            $ordenId = $this->paypal->modo() === 'simulacion'
                ? 'SIM-'.Str::upper(Str::random(17))
                : $this->paypal->crearOrden($referencia, $items, $subtotal, $iva, $total);
        } catch (\Throwable $e) {
            Log::error('PayPal crearOrden: '.$e->getMessage());

            return response()->json(['message' => 'No pudimos conectar con PayPal. Intenta de nuevo en unos minutos.'], 502);
        }

        Pago::create([
            'user_id' => $request->user()->id,
            'modo' => $this->paypal->modo(),
            'orden_id' => $ordenId,
            'moneda' => $this->paypal->moneda(),
            'subtotal' => $subtotal,
            'iva' => $iva,
            'monto' => $total,
            'cliente' => $cliente,
            'items' => array_map(fn ($i) => ['producto_id' => $i['id'], 'cantidad' => $i['cantidad'], 'precio' => $i['precio']], $items),
        ]);
        // Solo el navegador que creó la orden puede capturarla
        $request->session()->push('checkout.ordenes', $ordenId);

        return response()->json(['id' => $ordenId, 'modo' => $this->paypal->modo(), 'total' => $total, 'moneda' => $this->paypal->moneda()]);
    }

    /** Paso 3: cobra la orden aprobada y registra el pedido. */
    public function capturar(Request $request): JsonResponse
    {
        $request->validate(['orden_id' => ['required', 'string', 'max:60']]);
        $ordenId = $request->input('orden_id');

        if (! in_array($ordenId, $request->session()->get('checkout.ordenes', []), true)) {
            return response()->json(['message' => 'La orden de pago no corresponde a esta sesión.'], 403);
        }
        $pago = Pago::where('orden_id', $ordenId)->where('user_id', $request->user()->id)->first();
        if (! $pago) {
            return response()->json(['message' => 'La orden de pago no corresponde a tu cuenta.'], 403);
        }

        if ($pago->estado === 'completado' && $pago->pedido) {   // doble clic / reintento
            return response()->json(['redirect' => route('cuenta.pedido', $pago->pedido)]);
        }
        if ($pago->estado !== 'creado') {
            return response()->json(['message' => 'Esta orden de pago ya no es válida. Vuelve a intentarlo.'], 409);
        }

        // Antes de cobrar, confirma que sigue habiendo existencias
        foreach ($pago->items as $i) {
            $p = Producto::find($i['producto_id']);
            if (! $p || ! $p->activo || $p->stock < $i['cantidad']) {
                $pago->update(['estado' => 'fallido']);

                return response()->json(['message' => 'Uno de los productos se agotó mientras pagabas. No se realizó ningún cargo; actualiza tu carrito.'], 409);
            }
        }

        try {
            $respuesta = $pago->modo === 'simulacion' ? $this->capturaSimulada($pago) : $this->paypal->capturar($ordenId);
        } catch (\Throwable $e) {
            Log::error("PayPal capturar {$ordenId}: ".$e->getMessage());
            $pago->update(['estado' => 'fallido']);

            return response()->json(['message' => 'PayPal no pudo completar el cobro. No se realizó ningún cargo.'], 502);
        }

        $captura = data_get($respuesta, 'purchase_units.0.payments.captures.0');
        $cobrado = number_format((float) data_get($captura, 'amount.value'), 2, '.', '');
        if (data_get($respuesta, 'status') !== 'COMPLETED' || data_get($captura, 'status') !== 'COMPLETED'
            || $cobrado !== number_format((float) $pago->monto, 2, '.', '')
            || data_get($captura, 'amount.currency_code') !== $pago->moneda) {
            $pago->update(['estado' => 'fallido', 'respuesta' => $respuesta]);

            return response()->json(['message' => 'El pago no se completó. Si PayPal te hizo un cargo, contáctanos con tu número de orden '.$ordenId.'.'], 422);
        }

        $pedido = DB::transaction(function () use ($pago, $respuesta, $captura) {
            $datos = $pago->cliente;
            $cliente = Cliente::firstOrCreate(['email' => $datos['email']], [
                'tipo' => filled($datos['empresa'] ?? null) ? 'Empresa' : 'Persona',
                'nombre' => $datos['nombre'],
                'empresa' => $datos['empresa'] ?? null,
                'telefono' => $datos['telefono'],
                'ciudad' => $datos['ciudad'] ?? null,
            ]);

            $pedido = Pedido::create([
                'folio' => Pedido::siguienteFolio(),
                'cliente_id' => $cliente->id,
                'fecha' => now(),
                'fecha_entrega' => now()->addWeekdays(3),
                'estado' => 'en_proceso',
                'metodo_pago' => 'paypal',
                'notas' => "Compra en línea pagada con {$pago->modo_texto} · transacción ".data_get($captura, 'id'),
            ]);

            foreach ($pago->items as $i) {
                $producto = Producto::lockForUpdate()->find($i['producto_id']);
                $pedido->detalles()->create([
                    'producto_id' => $producto->id,
                    'cantidad' => $i['cantidad'],
                    'precio_unitario' => $i['precio'],
                    'importe' => round($i['precio'] * $i['cantidad'], 2),
                ]);
                $producto->decrement('stock', min($i['cantidad'], $producto->stock));
            }
            $pedido->recalcularTotales();

            $pago->update([
                'pedido_id' => $pedido->id,
                'estado' => 'completado',
                'captura_id' => data_get($captura, 'id'),
                'pagador_email' => data_get($respuesta, 'payer.email_address'),
                'respuesta' => $respuesta,
            ]);

            return $pedido;
        });

        Bitacora::registrar('crear', 'pedidos', "Pedido en línea {$pedido->folio} pagado con {$pago->modo_texto} por $".number_format($pedido->total, 2));
        $this->enviarConfirmacion($pedido, $pago->fresh());

        // Guarda el teléfono en la cuenta para la próxima compra
        if (blank($request->user()->telefono)) {
            $request->user()->forceFill(['telefono' => $pago->cliente['telefono']])->saveQuietly();
        }

        $request->session()->flash('compra_nueva', true);

        return response()->json(['redirect' => route('cuenta.pedido', $pedido)]);
    }

    // ------------------------------------------------------------------

    /**
     * Revisa existencias y calcula importes con los precios de la base de datos.
     *
     * @return array{0: array, 1: float, 2: float, 3: float}
     */
    private function calcular(Request $request): array
    {
        $productos = Producto::whereIn('id', collect($request->items)->pluck('producto_id'))->get()->keyBy('id');
        $items = [];
        $errores = [];
        foreach ($request->items as $n => $item) {
            $p = $productos[$item['producto_id']];
            if ($item['cantidad'] > $p->stock) {
                $errores["items.{$n}.cantidad"] = "Solo hay {$p->stock} pieza(s) de «{$p->nombre}».";
            }
            $items[] = ['id' => $p->id, 'nombre' => $p->nombre, 'sku' => $p->sku, 'cantidad' => (int) $item['cantidad'], 'precio' => (float) $p->precio];
        }
        if ($errores) {
            throw ValidationException::withMessages($errores);
        }

        // Mismo cálculo que Pedido::recalcularTotales()
        $subtotal = round(array_sum(array_map(fn ($i) => round($i['precio'] * $i['cantidad'], 2), $items)), 2);
        $iva = round($subtotal * Pedido::IVA, 2);

        return [$items, $subtotal, $iva, round($subtotal + $iva, 2)];
    }

    /** Respuesta con la misma forma que la captura real de PayPal (modo simulación). */
    private function capturaSimulada(Pago $pago): array
    {
        return [
            'id' => $pago->orden_id,
            'status' => 'COMPLETED',
            'simulado' => true,
            'payer' => ['email_address' => 'comprador-sandbox@personal.example.com'],
            'purchase_units' => [['payments' => ['captures' => [[
                'id' => 'SIMCAP-'.Str::upper(Str::random(12)),
                'status' => 'COMPLETED',
                'amount' => ['currency_code' => $pago->moneda, 'value' => number_format((float) $pago->monto, 2, '.', '')],
            ]]]]],
        ];
    }

    private function enviarConfirmacion(Pedido $pedido, Pago $pago): void
    {
        try {
            $pedido->load('cliente', 'usuario', 'detalles.producto');
            $pdf = Pdf::loadView('pdf.pedido', compact('pedido'))->setPaper('letter')->output();
            Mail::to($pedido->cliente->email)->send(new ComverzaMail(
                asunto: "Pago recibido · Pedido {$pedido->folio}",
                titulo: '¡Gracias por tu compra!',
                intro: "Hola {$pedido->cliente->nombre}, recibimos tu pago con PayPal. Adjuntamos tu comprobante de pago y el detalle del pedido en PDF.",
                filas: [
                    ['Folio', $pedido->folio],
                    ['Total pagado', '$'.number_format($pedido->total, 2).' '.$pago->moneda],
                    ['Método', $pago->modo_texto],
                    ['Transacción', $pago->captura_id],
                    ['Entrega estimada', $pedido->fecha_entrega?->format('d/m/Y') ?? 'Por confirmar'],
                ],
                botonTexto: 'Ver mis compras',
                botonUrl: route('cuenta'),
                adjuntos: [
                    ComverzaMail::adjunto(Comprobante::pdf($pago)->output(), "comprobante-{$pedido->folio}.pdf"),
                    ComverzaMail::adjunto($pdf, "pedido-{$pedido->folio}.pdf"),
                ],
            ));
        } catch (\Throwable $e) {
            Log::error("No se pudo enviar la confirmación del pedido {$pedido->folio}: ".$e->getMessage());
        }
    }
}
