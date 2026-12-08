@extends('layouts.panel')
@section('title', $producto->nombre)

@section('content')
<x-encabezado eyebrow="Producto" :titulo="$producto->nombre" :subtitulo="$producto->sku.' · '.$producto->categoria->nombre">
    <a class="btn btn-outline" href="{{ route('panel.productos.index') }}">← Volver</a>
    @can('productos.editar')<a class="btn btn-yellow" href="{{ route('panel.productos.edit', $producto) }}"><i data-lucide="pencil"></i> Editar</a>@endcan
</x-encabezado>

<div class="grid grid-3">
    <div class="card card-pad">
        <img src="{{ $producto->imagen_url }}" alt="" style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:14px">
        @if ($producto->imagenes->count())
            <div class="previews">@foreach ($producto->imagenes as $img)<div class="preview"><img src="{{ asset($img->ruta) }}" alt=""></div>@endforeach</div>
        @endif
    </div>
    <div class="card card-pad">
        <dl class="detail-list">
            <dt>Precio</dt><dd>${{ number_format($producto->precio, 2) }}</dd>
            <dt>Costo</dt><dd>${{ number_format($producto->costo, 2) }} ({{ $producto->margen }}% margen)</dd>
            <dt>Stock</dt><dd><span class="badge {{ $producto->stock_bajo ? 'badge-red' : 'badge-green' }}">{{ $producto->stock }} {{ $producto->unidad }}(s)</span> · mín {{ $producto->stock_minimo }}</dd>
            <dt>Proveedor</dt><dd>{{ $producto->proveedor?->razon_social ?? '—' }}</dd>
            <dt>Vendidos</dt><dd>{{ $ventas->unidades }} unidades · ${{ number_format($ventas->importe, 2) }}</dd>
            <dt>Ficha técnica</dt><dd>@if ($producto->ficha_tecnica)<a class="link" href="{{ asset($producto->ficha_tecnica) }}" target="_blank">Ver PDF ↗</a>@else — @endif</dd>
            <dt>Estado</dt><dd><span class="badge {{ $producto->activo ? 'badge-green' : 'badge-gray' }}">{{ $producto->activo ? 'Activo' : 'Inactivo' }}</span> @if($producto->destacado)<span class="badge badge-yellow">Destacado</span>@endif</dd>
        </dl>
        <p style="margin-top:16px;color:var(--muted);line-height:1.6">{{ $producto->descripcion }}</p>
    </div>
    <div class="card card-pad" style="text-align:center">
        <h3 style="color:var(--navy);margin-bottom:6px">QR de autenticidad</h3>
        <p style="color:var(--muted);font-size:13px;margin-bottom:12px">Pégalo en el producto: al escanearlo, el cliente confirma que es original.</p>
        <img src="{{ route('panel.productos.qr', $producto) }}?v={{ $producto->codigo_verificacion }}" alt="QR de autenticidad" style="width:200px;margin:0 auto">
        <div style="font-family:monospace;font-size:16px;font-weight:700;letter-spacing:1px;color:var(--navy);margin-top:8px">{{ $producto->codigo_verificacion }}</div>
        <p style="color:var(--muted);font-size:12px;margin-top:4px">
            {{ $producto->verificaciones }} consulta{{ $producto->verificaciones === 1 ? '' : 's' }}@if ($producto->verificado_en) · última {{ $producto->verificado_en->format('d/m/Y H:i') }}@endif
        </p>
        <div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-top:12px">
            <a class="btn btn-yellow btn-sm" href="{{ route('panel.productos.etiquetas', $producto) }}"><i data-lucide="printer"></i> Etiquetas PDF</a>
            <a class="btn btn-outline btn-sm" href="{{ route('panel.productos.qr', $producto) }}" download="qr-{{ $producto->sku }}.svg"><i data-lucide="download"></i> QR (SVG)</a>
            <a class="btn btn-outline btn-sm" href="{{ $producto->verificacion_url }}" target="_blank"><i data-lucide="shield-check"></i> Probar</a>
        </div>
        @can('productos.editar')
            <form method="POST" action="{{ route('panel.productos.regenerar-codigo', $producto) }}" class="js-confirm" style="margin-top:10px"
                  data-titulo="¿Generar un código nuevo?" data-mensaje="Las etiquetas ya impresas dejarán de ser válidas. Úsalo si detectas copias." data-boton="Sí, regenerar">
                @csrf <button class="btn btn-outline btn-sm" type="submit"><i data-lucide="refresh-cw"></i> Regenerar código</button>
            </form>
        @endcan
    </div>
</div>
@endsection
