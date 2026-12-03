@extends('layouts.app')

@section('title', 'Pago recibido | COMVERZA')

@section('content')
<section class="page-hero" style="padding-bottom:60px;background-image:linear-gradient(100deg, rgba(6,17,47,.97) 45%, rgba(6,17,47,.7)), url('{{ asset('images/landing/exito-clientes.jpg') }}')">
    <div class="container">
        <span class="hero-badge"><span></span>Pago confirmado</span>
        <h1>¡Gracias por tu compra, <strong>{{ $pedido->cliente->nombre }}!</strong></h1>
        <p>Enviamos la confirmación y el PDF de tu pedido a {{ $pedido->cliente->email }}.</p>
    </div>
</section>

<section class="checkout-section">
    <div class="container">
        <div class="co-card thanks-card">
            <div class="thanks-head">
                <div class="thanks-check">✓</div>
                <h2>Pedido {{ $pedido->folio }}</h2>
                <p>Tu pago fue aprobado y tu pedido ya está en proceso.</p>
            </div>

            <div class="thanks-meta">
                <div><span>Total pagado</span><strong>${{ number_format($pedido->total, 2) }} {{ $pedido->pago->moneda }}</strong></div>
                <div><span>Método</span><strong>{{ $pedido->pago->modo_texto }}</strong></div>
                <div><span>Transacción</span><strong>{{ $pedido->pago->captura_id }}</strong></div>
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
                <a href="{{ route('catalogo') }}" class="btn btn-yellow">Seguir comprando →</a>
                <a href="{{ route('home') }}" class="btn btn-dark">Volver al inicio</a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => window.COMVERZA_Carrito && window.COMVERZA_Carrito.vaciar());</script>
@endpush
