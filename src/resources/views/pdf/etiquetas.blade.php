<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><title>Etiquetas {{ $producto->sku }}</title>
<style>
    @page { margin: 22px 20px; }
    body { font-family: DejaVu Sans, sans-serif; color: #06112f; margin: 0; }
    table.hoja { width: 100%; border-collapse: separate; border-spacing: 8px; }
    td.etq { width: 33.33%; border: 1px dashed #9fb0cc; border-radius: 8px; padding: 8px; vertical-align: top; text-align: center; }
    .marca { font-size: 11px; font-weight: bold; letter-spacing: .5px; }
    .marca span { color: #c79a00; }
    .nombre { font-size: 8.5px; margin: 2px 0 4px; height: 22px; overflow: hidden; }
    .qr { width: 118px; height: 118px; }
    .codigo { font-size: 10px; font-weight: bold; letter-spacing: 1px; margin-top: 3px; }
    .ayuda { font-size: 7px; color: #5d7194; margin-top: 2px; }
</style>
</head>
<body>
<table class="hoja">
    @foreach (collect(range(1, $cantidad))->chunk(3) as $fila)
        <tr>
            @foreach ($fila as $i)
                <td class="etq">
                    <div class="marca">COMVER<span>ZA</span> · ORIGINAL</div>
                    <div class="nombre">{{ \Illuminate\Support\Str::limit($producto->nombre, 48) }} · {{ $producto->sku }}</div>
                    <img class="qr" src="{{ $qr }}" alt="QR">
                    <div class="codigo">{{ $producto->codigo_verificacion }}</div>
                    <div class="ayuda">Escanea o ingresa el código en<br>{{ preg_replace('#^https?://#', '', \App\Support\Autenticidad::base()) }}</div>
                </td>
            @endforeach
            @for ($v = $fila->count(); $v < 3; $v++)<td></td>@endfor
        </tr>
    @endforeach
</table>
</body></html>
