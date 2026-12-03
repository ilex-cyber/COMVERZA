<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Cliente mínimo de la API REST v2 de PayPal (Orders).
 *
 * Flujo: crearOrden() → el comprador aprueba en la ventana de PayPal →
 * capturar() cobra la orden. Con PAYPAL_MODE=sandbox todo ocurre en el
 * entorno de pruebas de PayPal (api-m.sandbox.paypal.com).
 */
class PayPal
{
    public function configurado(): bool
    {
        return filled(config('services.paypal.client_id')) && filled(config('services.paypal.secret'));
    }

    /** sandbox | live | simulacion */
    public function modo(): string
    {
        if (! $this->configurado()) {
            return 'simulacion';
        }

        return config('services.paypal.mode') === 'live' ? 'live' : 'sandbox';
    }

    public function clientId(): ?string
    {
        return config('services.paypal.client_id');
    }

    public function moneda(): string
    {
        return strtoupper(config('services.paypal.currency', 'MXN'));
    }

    private function baseUrl(): string
    {
        return $this->modo() === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }

    /** Token OAuth2 (client_credentials), en caché hasta poco antes de expirar. */
    private function token(): string
    {
        return Cache::remember('paypal.token.'.md5($this->clientId()), now()->addMinutes(30), function () {
            $r = Http::asForm()->timeout(20)
                ->withBasicAuth($this->clientId(), config('services.paypal.secret'))
                ->post($this->baseUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

            if (! $r->successful() || ! $r->json('access_token')) {
                throw new RuntimeException('PayPal rechazó las credenciales (revisa PAYPAL_CLIENT_ID y PAYPAL_CLIENT_SECRET).');
            }

            return $r->json('access_token');
        });
    }

    private function api()
    {
        return Http::withToken($this->token())->acceptJson()->asJson()->timeout(30);
    }

    /**
     * Crea la orden y devuelve su id.
     *
     * @param  array<int, array{nombre: string, sku: string, cantidad: int, precio: float}>  $items
     */
    public function crearOrden(string $referencia, array $items, float $subtotal, float $iva, float $total): string
    {
        $m = $this->moneda();
        $monto = fn (float $v) => ['currency_code' => $m, 'value' => number_format($v, 2, '.', '')];

        $r = $this->api()->withHeaders(['PayPal-Request-Id' => $referencia])
            ->post($this->baseUrl().'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $referencia,
                    'description' => 'Compra en COMVERZA',
                    'amount' => $monto($total) + ['breakdown' => [
                        'item_total' => $monto($subtotal),
                        'tax_total' => $monto($iva),
                    ]],
                    'items' => array_map(fn ($i) => [
                        'name' => mb_substr($i['nombre'], 0, 127),
                        'sku' => $i['sku'],
                        'quantity' => (string) $i['cantidad'],
                        'unit_amount' => $monto($i['precio']),
                        'category' => 'PHYSICAL_GOODS',
                    ], $items),
                ]],
                'payment_source' => ['paypal' => ['experience_context' => [
                    'brand_name' => 'COMVERZA',
                    'locale' => 'es-MX',
                    'shipping_preference' => 'NO_SHIPPING',
                    'user_action' => 'PAY_NOW',
                ]]],
            ]);

        if (! $r->successful() || ! $r->json('id')) {
            throw new RuntimeException('PayPal no pudo crear la orden: '.($r->json('details.0.description') ?? $r->json('message') ?? $r->status()));
        }

        return $r->json('id');
    }

    /** Captura (cobra) una orden aprobada y devuelve la respuesta completa de PayPal. */
    public function capturar(string $ordenId): array
    {
        $r = $this->api()->withHeaders(['PayPal-Request-Id' => 'captura-'.$ordenId])
            ->withBody('{}', 'application/json')
            ->post($this->baseUrl().'/v2/checkout/orders/'.urlencode($ordenId).'/capture');

        if (! $r->successful()) {
            throw new RuntimeException('PayPal no pudo cobrar el pago: '.($r->json('details.0.description') ?? $r->json('message') ?? $r->status()));
        }

        return $r->json();
    }
}
