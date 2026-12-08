<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Support\Autenticidad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Verificación pública de autenticidad: el QR de la etiqueta abre /verificar/{código}.
 */
class VerificacionController extends Controller
{
    /** Formulario para teclear el código a mano (o redirige si llega ?codigo=). */
    public function index(Request $request)
    {
        if ($request->filled('codigo')) {
            $codigo = Autenticidad::normalizar((string) $request->query('codigo'));

            return $codigo
                ? redirect()->route('verificar.codigo', $codigo)
                : $this->noReconocido((string) $request->query('codigo'));
        }

        return view('pages.verificar', ['codigo' => null, 'producto' => null, 'resultado' => null]);
    }

    public function show(Request $request, string $codigo)
    {
        $normal = Autenticidad::normalizar($codigo);
        if ($normal && $normal !== $codigo) {
            return redirect()->route('verificar.codigo', $normal);   // URL canónica
        }

        $producto = $normal ? Producto::with('categoria')->where('codigo_verificacion', $normal)->first() : null;

        if (! $producto) {
            return $this->noReconocido($codigo);
        }

        // Se guarda cuántas veces se ha consultado el código: si un código «nuevo» ya
        // tiene muchas consultas, puede ser una etiqueta copiada. Una misma sesión
        // que recarga la página no cuenta dos veces.
        $anterior = $producto->verificado_en;
        $vistos = $request->session()->get('codigos_verificados', []);
        if (! in_array($normal, $vistos, true)) {
            // Incremento atómico y sin tocar updated_at del producto.
            Producto::whereKey($producto->id)->toBase()
                ->update(['verificaciones' => DB::raw('verificaciones + 1'), 'verificado_en' => now()]);
            $producto->verificaciones++;
            $request->session()->put('codigos_verificados', array_slice([...$vistos, $normal], -50));
        }

        return view('pages.verificar', [
            'codigo' => $normal,
            'producto' => $producto,
            'resultado' => $producto->activo ? 'autentico' : 'descontinuado',
            'anterior' => $anterior,
        ]);
    }

    private function noReconocido(string $codigo)
    {
        return response()->view('pages.verificar', [
            'codigo' => mb_substr(trim($codigo), 0, 40), 'producto' => null, 'resultado' => 'no_reconocido',
        ], 404);
    }
}
