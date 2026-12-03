@extends('layouts.app')

@section('title', 'Mi cuenta | COMVERZA')

@section('content')
<section class="page-hero" style="padding-bottom:60px;background-image:linear-gradient(100deg, rgba(6,17,47,.97) 45%, rgba(6,17,47,.7)), url('{{ asset('images/landing/oficina-operaciones.jpg') }}')">
    <div class="container">
        <span class="hero-badge"><span></span>Mi cuenta</span>
        <h1>Hola, <strong>{{ auth()->user()->name }}</strong></h1>
        <p>Consulta tus compras y descarga tus comprobantes de pago.</p>
    </div>
</section>

<section class="checkout-section">
    <div class="container checkout-grid">
        <div class="co-card">
            @if (session('success'))<div class="co-alert co-alert--ok">{{ session('success') }}</div>@endif

            <h2>Mis compras</h2>
            <p class="co-sub">{{ $compras->count() }} compra{{ $compras->count() === 1 ? '' : 's' }} pagada{{ $compras->count() === 1 ? '' : 's' }} en línea.</p>

            @forelse ($compras as $pago)
                @php($p = $pago->pedido)
                <article class="order-row">
                    <div class="order-main">
                        <strong>{{ $p->folio }}</strong>
                        <small>{{ $pago->updated_at->format('d/m/Y H:i') }} · {{ $p->detalles->sum('cantidad') }} artículo{{ $p->detalles->sum('cantidad') === 1 ? '' : 's' }} · {{ $pago->modo_texto }}</small>
                        <small class="order-items">{{ $p->detalles->map(fn ($d) => $d->producto->nombre)->implode(', ') }}</small>
                    </div>
                    <div class="order-side">
                        <span class="badge-estado badge-{{ $p->estado }}">{{ $p->estado_texto }}</span>
                        <b>${{ number_format($p->total, 2) }} {{ $pago->moneda }}</b>
                        <div class="order-actions">
                            <a href="{{ route('cuenta.comprobante', $p) }}" class="btn-mini btn-mini--yellow" title="Descargar comprobante de pago">⬇ Comprobante</a>
                            <a href="{{ route('cuenta.pedido', $p) }}" class="btn-mini">Ver detalle</a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="co-empty">
                    <strong>Aún no tienes compras</strong>
                    Cuando pagues un pedido con PayPal aparecerá aquí con su comprobante.<br>
                    <a class="btn btn-yellow" href="{{ route('catalogo') }}">Ver catálogo →</a>
                </div>
            @endforelse
        </div>

        <aside class="co-card co-summary">
            <h2>Mis datos</h2>
            <dl class="co-totals" style="grid-template-columns:auto 1fr">
                <dt>Nombre</dt><dd>{{ auth()->user()->name }}</dd>
                <dt>Correo</dt><dd>{{ auth()->user()->email }}</dd>
                <dt>Teléfono</dt><dd>{{ auth()->user()->telefono ?: '—' }}</dd>
            </dl>
            <a class="btn btn-yellow" style="width:100%" href="{{ route('checkout') }}">Ir a mi carrito</a>
            <form method="POST" action="{{ route('logout') }}" style="margin-top:12px">
                @csrf
                <button class="btn btn-light" style="width:100%" type="submit">Cerrar sesión</button>
            </form>
        </aside>
    </div>
</section>
@endsection
