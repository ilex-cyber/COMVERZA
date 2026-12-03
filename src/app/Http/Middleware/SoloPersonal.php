<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * El panel es solo para el personal: las cuentas de clientes se envían a «Mi cuenta».
 */
class SoloPersonal
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->esCliente()) {
            return redirect()->route('cuenta');
        }

        return $next($request);
    }
}
