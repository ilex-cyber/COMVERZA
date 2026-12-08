@extends('layouts.app')

@section('title', 'Verificar autenticidad | COMVERZA')

@section('content')
<section class="page-hero" style="padding-bottom:60px;background-image:linear-gradient(100deg, rgba(6,17,47,.97) 45%, rgba(6,17,47,.7)), url('{{ asset('images/landing/oficina-operaciones.jpg') }}')">
    <div class="container">
        <span class="hero-badge"><span></span>Autenticidad</span>
        <h1>Verifica que tu producto sea <strong>original</strong></h1>
        <p>Escanea el código QR de la etiqueta o escribe el código que aparece debajo de él.</p>
    </div>
</section>

<section class="checkout-section">
    <div class="container verif-wrap">

        @if ($resultado === 'autentico' || $resultado === 'descontinuado')
            <div class="co-card verif-result verif-ok">
                <div class="verif-icon">✓</div>
                <h2>Producto auténtico COMVERZA</h2>
                <p class="co-sub">El código <b>{{ $codigo }}</b> está registrado y corresponde a este producto.</p>

                <div class="verif-producto">
                    <img src="{{ $producto->imagen_url }}" alt="">
                    <div>
                        <strong>{{ $producto->nombre }}</strong>
                        <small>SKU {{ $producto->sku }} · {{ $producto->categoria->nombre }}</small>
                        @if ($resultado === 'descontinuado')
                            <span class="badge-estado badge-descontinuado">Producto descontinuado</span>
                        @else
                            <span class="badge-estado badge-entregado">Disponible en catálogo</span>
                        @endif
                    </div>
                </div>

                <dl class="co-totals" style="grid-template-columns:auto 1fr">
                    <dt>Consultas de este código</dt><dd data-verificaciones>{{ $producto->verificaciones }}</dd>
                    <dt>Consulta anterior</dt><dd>{{ $anterior?->format('d/m/Y H:i') ?? 'Esta es la primera' }}</dd>
                </dl>

                <div class="co-alert co-alert--info">
                    <b>¿Cómo saber si la etiqueta es copia?</b>
                    Compara la foto y el nombre con tu producto. Si acabas de comprarlo y el código ya tenía muchas consultas,
                    o la descripción no coincide, <a class="co-link" href="{{ route('contacto') }}">repórtalo aquí</a> citando el código.
                </div>
                <a class="btn btn-yellow" href="{{ route('catalogo') }}">Ver catálogo →</a>
            </div>
        @elseif ($resultado === 'no_reconocido')
            <div class="co-card verif-result verif-bad">
                <div class="verif-icon">✕</div>
                <h2>Código no reconocido</h2>
                <p class="co-sub">El código <b>{{ $codigo }}</b> no corresponde a ningún producto COMVERZA.</p>
                <div class="co-alert co-alert--error">
                    <b>El producto podría no ser original.</b>
                    Revisa que escribiste el código completo (formato <code>CVZ-XXXX-XXXX-XXXX</code>). Si es correcto,
                    <a class="co-link" href="{{ route('contacto') }}">contáctanos</a> e indícanos dónde lo compraste.
                </div>
            </div>
        @endif

        <div class="co-card">
            <h2>{{ $resultado ? 'Verificar otro código' : 'Ingresa el código' }}</h2>
            <p class="co-sub">Lo encuentras debajo del código QR en la etiqueta del producto.</p>
            <form method="GET" action="{{ route('verificar') }}" class="verif-form">
                <input type="text" name="codigo" required maxlength="40" autocomplete="off" spellcheck="false"
                       placeholder="CVZ-XXXX-XXXX-XXXX" aria-label="Código de autenticidad">
                <button class="btn btn-yellow" type="submit">Verificar</button>
            </form>
        </div>
    </div>
</section>
@endsection
