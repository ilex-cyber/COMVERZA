<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><title>Comprobante de pago {{ $pago->folio_comprobante }}</title>@include('pdf._estilos')
<style>
    .stamp { display: inline-block; border: 2px solid #0a8a50; color: #0a8a50; font-weight: bold; font-size: 15px; letter-spacing: 2px; padding: 4px 12px; border-radius: 6px; }
    .datos td { padding: 3px 0; vertical-align: top; }
    .datos td.l { color: #7183a0; width: 42%; }
    .total-box { background: #06112f; color: #fff; padding: 12px 16px; margin-top: 4px; }
    .total-box b { color: #ffd533; font-size: 20px; }
    .sandbox { background: #fff7d6; color: #7a5800; border: 1px solid #ffe58a; padding: 8px 10px; border-radius: 6px; margin-top: 14px; }
</style>
</head>
<body>
<div class="footer">COMVERZA · Comprobante {{ $pago->folio_comprobante }} · Generado el {{ now()->format('d/m/Y H:i') }}</div>

<div class="head"><table><tr>
    <td><div class="brand">COMVER<span>ZA</span></div><div class="muted">Business Platform</div></td>
    <td style="text-align:right">
        <div style="font-size:16px;font-weight:bold">COMPROBANTE DE PAGO</div>
        <div class="muted">Folio {{ $pago->folio_comprobante }} · Pedido {{ $pedido->folio }}</div>
    </td>
</tr></table></div>

<table style="width:100%"><tr>
    <td style="vertical-align:middle">
        <span class="stamp">PAGADO</span>
        <span class="muted" style="margin-left:8px">el {{ $pago->updated_at->format('d/m/Y \a \l\a\s H:i') }} h</span>
    </td>
    <td style="text-align:right;vertical-align:middle">
        <div class="total-box">Total pagado<br><b>${{ number_format($pago->monto, 2) }} {{ $pago->moneda }}</b></div>
    </td>
</tr></table>

<table style="width:100%;margin-top:16px"><tr>
    <td style="width:48%;vertical-align:top" class="box">
        <div class="muted">CLIENTE</div>
        <b style="font-size:12px">{{ $pedido->cliente->empresa ?: $pedido->cliente->nombre }}</b><br>
        @if ($pedido->cliente->empresa){{ $pedido->cliente->nombre }}<br>@endif
        {{ $pedido->cliente->email }}<br>
        Tel. {{ $pedido->cliente->telefono }}@if ($pedido->cliente->ciudad) · {{ $pedido->cliente->ciudad }}@endif
    </td>
    <td style="width:4%"></td>
    <td style="vertical-align:top" class="box">
        <div class="muted">DATOS DEL PAGO</div>
        <table class="datos" style="width:100%">
            <tr><td class="l">Método</td><td>{{ $pago->modo_texto }}</td></tr>
            <tr><td class="l">ID de orden PayPal</td><td>{{ $pago->orden_id }}</td></tr>
            <tr><td class="l">ID de transacción</td><td>{{ $pago->captura_id }}</td></tr>
            <tr><td class="l">Cuenta pagadora</td><td>{{ $pago->pagador_email ?: '—' }}</td></tr>
            <tr><td class="l">Estado</td><td><span class="badge">COMPLETADO</span></td></tr>
        </table>
    </td>
</tr></table>

<h2>Conceptos</h2>
<table class="t">
    <thead><tr><th>SKU</th><th>Descripción</th><th class="num">Cant.</th><th class="num">Precio unit.</th><th class="num">Importe</th></tr></thead>
    <tbody>
    @foreach ($pedido->detalles as $d)
        <tr><td>{{ $d->producto->sku }}</td><td>{{ $d->producto->nombre }}</td><td class="num">{{ $d->cantidad }}</td>
            <td class="num">${{ number_format($d->precio_unitario, 2) }}</td><td class="num">${{ number_format($d->importe, 2) }}</td></tr>
    @endforeach
    </tbody>
</table>

<table style="width:40%;margin-left:60%;margin-top:12px" class="t">
    <tr><td>Subtotal</td><td class="num">${{ number_format($pago->subtotal, 2) }}</td></tr>
    <tr><td>IVA 16%</td><td class="num">${{ number_format($pago->iva, 2) }}</td></tr>
    <tr><td style="background:#06112f;color:#ffd533;font-weight:bold">TOTAL {{ $pago->moneda }}</td><td class="num" style="background:#06112f;color:#fff;font-weight:bold;font-size:13px">${{ number_format($pago->monto, 2) }}</td></tr>
</table>

@if ($pago->modo !== 'live')
    <div class="sandbox"><b>Pago de prueba.</b> Esta operación se realizó en el entorno {{ $pago->modo === 'sandbox' ? 'Sandbox de PayPal' : 'de simulación' }}; no se movió dinero real.</div>
@endif
<p class="muted" style="margin-top:18px">Este comprobante acredita el pago del pedido {{ $pedido->folio }} y no sustituye a un comprobante fiscal (CFDI). Consérvalo para cualquier aclaración citando el ID de transacción.</p>
</body></html>
