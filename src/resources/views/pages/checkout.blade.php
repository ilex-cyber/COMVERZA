@extends('layouts.app')

@section('title', 'Carrito y pago | COMVERZA')

@section('styles')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endsection

@section('content')
<section class="page-hero" style="padding-bottom:60px;background-image:linear-gradient(100deg, rgba(6,17,47,.97) 45%, rgba(6,17,47,.7)), url('{{ asset('images/landing/almacen-inventario.jpg') }}')">
    <div class="container">
        <span class="hero-badge"><span></span>Compra segura</span>
        <h1>Tu carrito, <strong>listo para pagar.</strong></h1>
        <p>Revisa tus productos, captura tus datos y paga con PayPal.</p>
    </div>
</section>

<section class="checkout-section">
    <div class="container checkout-grid">
        <div>
            <div class="co-card">
                <h2><span class="co-step">1</span>Productos</h2>
                <p class="co-sub">Precios y existencias en tiempo real.</p>
                <ul class="co-items" id="coItems">
                    <li class="skeleton" style="height:70px;border-radius:12px"></li>
                </ul>
            </div>

            <div class="co-card" id="coDatosCard">
                <h2><span class="co-step">2</span>Tus datos</h2>
                <p class="co-sub">Comprando como <b>{{ $usuario->email }}</b>. Tu comprobante quedará en <a class="co-link" href="{{ route('cuenta') }}">Mi cuenta</a> y te lo enviamos por correo.</p>
                <form class="co-form" id="coForm" novalidate onsubmit="return false">
                    <div class="co-field">
                        <label for="nombre">Nombre completo</label>
                        <input id="nombre" name="nombre" autocomplete="name" maxlength="100" required value="{{ $cliente->nombre ?? $usuario->name }}">
                        <span class="co-error" data-error-for="nombre"></span>
                    </div>
                    <div class="co-field">
                        <label for="empresa">Empresa <small>(opcional)</small></label>
                        <input id="empresa" name="empresa" autocomplete="organization" maxlength="150" value="{{ $cliente->empresa ?? '' }}">
                        <span class="co-error" data-error-for="empresa"></span>
                    </div>
                    <div class="co-field">
                        <label for="email">Correo electrónico <small>(de tu cuenta)</small></label>
                        <input id="email" type="email" value="{{ $usuario->email }}" readonly class="co-readonly">
                    </div>
                    <div class="co-field">
                        <label for="telefono">Teléfono <small>(10 dígitos)</small></label>
                        <input id="telefono" name="telefono" type="tel" inputmode="numeric" autocomplete="tel-national" maxlength="10" required value="{{ $cliente->telefono ?? $usuario->telefono }}">
                        <span class="co-error" data-error-for="telefono"></span>
                    </div>
                    <div class="co-field full">
                        <label for="ciudad">Ciudad <small>(opcional)</small></label>
                        <input id="ciudad" name="ciudad" autocomplete="address-level2" maxlength="80" value="{{ $cliente->ciudad ?? '' }}">
                        <span class="co-error" data-error-for="ciudad"></span>
                    </div>
                </form>
            </div>
        </div>

        <aside class="co-card co-summary">
            <h2><span class="co-step">3</span>Pago</h2>
            <p class="co-sub">Montos en pesos mexicanos ({{ $moneda }}), IVA incluido.</p>

            <dl class="co-totals">
                <dt>Subtotal</dt><dd id="coSubtotal">$0.00</dd>
                <dt>IVA 16 %</dt><dd id="coIva">$0.00</dd>
                <dt class="co-total">Total</dt><dd class="co-total" id="coTotal">$0.00</dd>
            </dl>

            @if ($paypalModo === 'simulacion')
                <div class="co-alert co-alert--warn">
                    <b>Modo simulación de PayPal</b>
                    No se conecta a PayPal ni se cobra nada. Para usar el sandbox real agrega
                    <code>PAYPAL_CLIENT_ID</code> y <code>PAYPAL_CLIENT_SECRET</code> en el archivo <code>.env</code>.
                </div>
            @elseif ($paypalModo === 'sandbox')
                <div class="co-alert co-alert--info">
                    <b>PayPal Sandbox (pruebas)</b>
                    Paga con una cuenta personal de prueba de developer.paypal.com. No se cobra dinero real.
                </div>
            @endif

            <div class="co-alert co-alert--error" id="coError" hidden></div>

            <div id="paypalBotones">
                @if ($paypalModo === 'simulacion')
                    <button type="button" class="pp-sim-btn" id="ppSimBtn">
                        <span class="pp-txt">Pagar con</span><span class="pp-1">Pay</span><span class="pp-2">Pal</span>
                    </button>
                @endif
            </div>
            <p class="co-lock">🔒 El cobro se confirma en el servidor antes de registrar tu pedido.</p>
        </aside>
    </div>
</section>

@if ($paypalModo === 'simulacion')
{{-- Ventana que imita la aprobación del pago en PayPal (solo modo simulación) --}}
<div class="pp-modal" id="ppModal" hidden role="dialog" aria-modal="true" aria-labelledby="ppTitulo">
    <div class="pp-window">
        <div class="pp-head">
            <span class="pp-logo"><span class="pp-1">Pay</span><span class="pp-2">Pal</span></span>
            <span class="pp-badge">SANDBOX · SIMULACIÓN</span>
        </div>
        <div class="pp-body">
            <h3 id="ppTitulo">Paga con PayPal</h3>
            <p>Estás pagando a <b>COMVERZA</b>.</p>
            <div class="pp-account">
                <span class="pp-avatar">CS</span>
                <div><b>Comprador Sandbox</b><small>comprador-sandbox@personal.example.com</small></div>
            </div>
            <div class="pp-amount"><span>Total</span><b id="ppMonto">—</b></div>
            <p style="font-size:12px;margin-top:10px">Orden <span id="ppOrden">—</span></p>
            <div class="pp-actions">
                <button type="button" class="pp-pay" id="ppAprobar">Pagar ahora</button>
                <button type="button" class="pp-cancel" id="ppCancelar">Cancelar y volver a COMVERZA</button>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
@if (in_array($paypalModo, ['sandbox', 'live']))
<script src="https://www.paypal.com/sdk/js?client-id={{ urlencode($paypalClientId) }}&currency={{ $moneda }}&intent=capture&locale=es_MX&components=buttons&disable-funding=paylater,venmo" data-namespace="paypal"></script>
@endif
<script>
document.addEventListener('DOMContentLoaded', () => {
    const API = '{{ url('/api/v1') }}';
    const RUTAS = { orden: '{{ route('checkout.orden') }}', capturar: '{{ route('checkout.capturar') }}', catalogo: '{{ route('catalogo') }}' };
    const MODO = @json($paypalModo);
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const Carrito = window.COMVERZA_Carrito;
    const $ = id => document.getElementById(id);
    const mxn = v => Number(v).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' });
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    let productos = {};   // id → producto de la API
    let ocupado = false;

    // ---------- Carrito ----------
    function lineas() {
        return Object.entries(Carrito.items())
            .filter(([id]) => productos[id])
            .map(([id, cantidad]) => ({ producto: productos[id], cantidad }));
    }

    function pintar() {
        const ls = lineas();
        if (!ls.length) {
            $('coItems').innerHTML = `<li class="co-empty"><strong>Tu carrito está vacío</strong>Agrega productos desde el catálogo para comprarlos aquí.<br><a class="btn btn-yellow" href="${RUTAS.catalogo}">Ver catálogo →</a></li>`;
        } else {
            $('coItems').innerHTML = ls.map(({ producto: p, cantidad }, i) => `
                <li class="co-item" data-id="${p.id}">
                    <img src="${esc(p.imagen)}" alt="">
                    <div>
                        <strong>${esc(p.nombre)}</strong>
                        <small>${esc(p.sku)} · ${mxn(p.precio)} c/u · ${p.stock} disponibles</small>
                        <div class="co-qty">
                            <button type="button" data-delta="-1" aria-label="Quitar uno">−</button>
                            <input type="number" min="1" max="${p.stock}" value="${cantidad}" aria-label="Cantidad">
                            <button type="button" data-delta="1" aria-label="Agregar uno">+</button>
                            <button type="button" class="co-remove">Eliminar</button>
                        </div>
                        <span class="co-item-error" data-error-for="items.${i}.cantidad"></span>
                    </div>
                    <span class="co-price">${mxn(p.precio * cantidad)}</span>
                </li>`).join('');
        }
        const subtotal = ls.reduce((s, { producto, cantidad }) => s + Math.round(producto.precio * cantidad * 100) / 100, 0);
        const iva = Math.round(subtotal * 16) / 100;
        $('coSubtotal').textContent = mxn(subtotal);
        $('coIva').textContent = mxn(iva);
        $('coTotal').textContent = mxn(subtotal + iva);
        const sim = $('ppSimBtn'); if (sim) sim.disabled = !ls.length;
        $('paypalBotones').style.display = ls.length ? '' : 'none';
    }

    $('coItems').addEventListener('click', e => {
        const li = e.target.closest('.co-item'); if (!li || ocupado) return;
        const id = li.dataset.id, p = productos[id], actual = Carrito.items()[id] || 0;
        if (e.target.closest('.co-remove')) return Carrito.quitar(id);
        const b = e.target.closest('[data-delta]');
        if (b) Carrito.fijar(id, Math.max(1, Math.min(p.stock, actual + Number(b.dataset.delta))));
    });
    $('coItems').addEventListener('change', e => {
        const li = e.target.closest('.co-item'); if (!li) return;
        const p = productos[li.dataset.id];
        Carrito.fijar(li.dataset.id, Math.max(1, Math.min(p.stock, parseInt(e.target.value, 10) || 1)));
    });
    document.addEventListener('carrito:cambio', pintar);

    fetch(`${API}/productos?activos=1`).then(r => r.json()).then(({ data }) => {
        data.forEach(p => productos[p.id] = p);
        // Limpia del carrito los productos que ya no existen o se agotaron
        Object.keys(Carrito.items()).forEach(id => { if (!productos[id] || productos[id].stock < 1) Carrito.quitar(id); });
        Object.entries(Carrito.items()).forEach(([id, n]) => { if (n > productos[id].stock) Carrito.fijar(id, productos[id].stock); });
        pintar();
    }).catch(() => $('coItems').innerHTML = '<li class="api-error">No pudimos cargar tu carrito. Recarga la página.</li>');

    // ---------- Validación ----------
    const reglas = {
        nombre: v => /^[\p{L}\s.]{3,100}$/u.test(v.trim()) || 'Escribe tu nombre (solo letras, mínimo 3).',
        telefono: v => /^\d{10}$/.test(v.trim()) || 'El teléfono debe tener 10 dígitos.',
    };

    function limpiarErrores() {
        document.querySelectorAll('[data-error-for]').forEach(e => e.textContent = '');
        document.querySelectorAll('#coForm input').forEach(i => i.classList.remove('invalid'));
        $('coError').hidden = true;
    }

    function mostrarErrores(errores) {
        Object.entries(errores).forEach(([campo, msgs]) => {
            const span = document.querySelector(`[data-error-for="${campo}"]`);
            const msg = Array.isArray(msgs) ? msgs[0] : msgs;
            if (span) span.textContent = msg; else mostrarError(msg);
            const input = $('coForm').elements[campo]; if (input) input.classList.add('invalid');
        });
        const primero = document.querySelector('.invalid, .co-item-error:not(:empty)');
        if (primero) primero.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function mostrarError(msg) {
        $('coError').innerHTML = esc(msg);
        $('coError').hidden = false;
    }

    function validar() {
        limpiarErrores();
        const errores = {};
        Object.entries(reglas).forEach(([campo, regla]) => {
            const r = regla($('coForm').elements[campo].value);
            if (r !== true) errores[campo] = r;
        });
        if (!lineas().length) errores._ = 'Tu carrito está vacío.';
        if (Object.keys(errores).length) { mostrarErrores(errores); return false; }
        return true;
    }

    function datos() {
        const f = Object.fromEntries(new FormData($('coForm')));
        f.items = lineas().map(({ producto, cantidad }) => ({ producto_id: producto.id, cantidad }));
        return f;
    }

    async function post(url, body) {
        const r = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify(body),
        });
        const json = await r.json().catch(() => ({}));
        if (r.status === 401 || r.status === 419) {   // sesión vencida: volver a iniciar sesión
            location.href = '{{ route('login') }}';
            throw new Error('sesion');
        }
        if (!r.ok) {
            if (r.status === 422 && json.errors) mostrarErrores(json.errors);
            else mostrarError(json.message || 'Ocurrió un error inesperado. Intenta de nuevo.');
            throw new Error(json.message || r.status);
        }
        return json;
    }

    const crearOrden = () => post(RUTAS.orden, datos());
    const capturar = async ordenId => {
        const { redirect } = await post(RUTAS.capturar, { orden_id: ordenId });
        location.href = redirect;
    };

    // ---------- PayPal Sandbox real (SDK oficial) ----------
    if (MODO !== 'simulacion') {
        if (!window.paypal) {
            mostrarError('No se pudo cargar PayPal. Revisa tu conexión o el PAYPAL_CLIENT_ID.');
            return;
        }
        paypal.Buttons({
            style: { layout: 'vertical', color: 'gold', shape: 'pill', label: 'pay', height: 48 },
            onClick: (data, actions) => validar() ? actions.resolve() : actions.reject(),
            createOrder: () => crearOrden().then(o => o.id),
            onApprove: data => { ocupado = true; return capturar(data.orderID).catch(() => { ocupado = false; }); },
            onCancel: () => mostrarError('Cancelaste el pago. Tu carrito sigue guardado.'),
            onError: err => { console.error(err); if ($('coError').hidden) mostrarError('PayPal no pudo procesar el pago. Intenta de nuevo.'); },
        }).render('#paypalBotones');
        return;
    }

    // ---------- Modo simulación ----------
    let ordenSim = null;
    const cerrarModal = () => { $('ppModal').hidden = true; };

    $('ppSimBtn').addEventListener('click', async () => {
        if (!validar()) return;
        $('ppSimBtn').disabled = true;
        try {
            const o = await crearOrden();
            ordenSim = o.id;
            $('ppMonto').textContent = `${mxn(o.total)} ${o.moneda}`;
            $('ppOrden').textContent = o.id;
            $('ppModal').hidden = false;
            $('ppAprobar').focus();
        } catch (e) { /* el error ya se mostró */ }
        $('ppSimBtn').disabled = false;
    });
    $('ppCancelar').addEventListener('click', () => { cerrarModal(); mostrarError('Cancelaste el pago. Tu carrito sigue guardado.'); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !$('ppModal').hidden && !ocupado) $('ppCancelar').click(); });
    $('ppAprobar').addEventListener('click', async () => {
        ocupado = true;
        $('ppAprobar').disabled = true;
        $('ppAprobar').textContent = 'Procesando pago…';
        try { await capturar(ordenSim); }
        catch (e) { cerrarModal(); ocupado = false; $('ppAprobar').disabled = false; $('ppAprobar').textContent = 'Pagar ahora'; }
    });
});
</script>
@endpush
