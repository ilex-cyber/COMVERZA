@extends('layouts.app')

@php($nueva = session('compra_nueva'))

@section('title', ($nueva ? 'Pago recibido' : 'Compra '.$pedido->folio).' | COMVERZA')

@section('content')
<section class="page-hero" style="padding-bottom:60px;background-image:linear-gradient(100deg, rgba(6,17,47,.97) 45%, rgba(6,17,47,.7)), url('{{ asset('images/landing/exito-clientes.jpg') }}')">
    <div class="container">
        @if ($nueva)
            <span class="hero-badge"><span></span>Pago confirmado</span>
            <h1>¡Gracias por tu compra, <strong>{{ $pedido->cliente->nombre }}!</strong></h1>
            <p>Enviamos tu comprobante de pago y el PDF del pedido a {{ $pedido->cliente->email }}.</p>
        @else
            <span class="hero-badge"><span></span>Mi cuenta</span>
            <h1>Compra <strong>{{ $pedido->folio }}</strong></h1>
            <p>Pagada el {{ $pago->updated_at->format('d/m/Y \a \l\a\s H:i') }} con {{ $pago->modo_texto }}.</p>
        @endif
    </div>
</section>

<section class="checkout-section">
    <div class="container">
        <div class="co-card thanks-card">
            <div class="thanks-head">
                <div class="thanks-check">✓</div>
                <h2>Pedido {{ $pedido->folio }}</h2>
                <p>Pago aprobado · pedido {{ mb_strtolower($pedido->estado_texto) }}.</p>
            </div>

            <div class="thanks-meta">
                <div><span>Total pagado</span><strong>${{ number_format($pedido->total, 2) }} {{ $pago->moneda }}</strong></div>
                <div><span>Método</span><strong>{{ $pago->modo_texto }}</strong></div>
                <div><span>Transacción</span><strong>{{ $pago->captura_id }}</strong></div>
                <div><span>Entrega estimada</span><strong>{{ $pedido->fecha_entrega?->format('d/m/Y') ?? 'Por confirmar' }}</strong></div>
            </div>

            <ul class="co-items">
                @foreach ($pedido->detalles as $d)
                    <li class="co-item">
                        <img src="{{ $d->producto->imagen_url }}" alt="">
                        <div><strong>{{ $d->producto->nombre }}</strong><small>{{ $d->producto->sku }} · {{ $d->cantidad }} × ${{ number_format($d->precio_unitario, 2) }}</small></div>
                        <span class="co-price">${{ number_format($d->importe, 2) }}</span>
                    </li>
                @endforeach
            </ul>

            <dl class="co-totals" style="max-width:300px;margin-left:auto">
                <dt>Subtotal</dt><dd>${{ number_format($pedido->subtotal, 2) }}</dd>
                <dt>IVA 16 %</dt><dd>${{ number_format($pedido->iva, 2) }}</dd>
                <dt class="co-total">Total</dt><dd class="co-total">${{ number_format($pedido->total, 2) }}</dd>
            </dl>

            <div class="thanks-actions">
                <a href="{{ route('cuenta.comprobante', $pedido) }}" class="btn btn-yellow">⬇ Descargar comprobante (PDF)</a>
                <a href="{{ route('cuenta') }}" class="btn btn-dark">Ver mis compras</a>
                <a href="{{ route('catalogo') }}" class="btn btn-light">Seguir comprando →</a>
            </div>
        </div>
    </div>
</section>
@endsection

@if ($nueva)
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => window.COMVERZA_Carrito && window.COMVERZA_Carrito.vaciar());</script>
@endpush
@endif
