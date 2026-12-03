<?php

namespace Tests\Feature;

use App\Mail\ComverzaMail;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Producto;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutPayPalTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected $seeder = DatabaseSeeder::class;

    private function cliente(): array
    {
        return ['nombre' => 'Ana López', 'email' => 'ana.compras@example.com', 'telefono' => '5512345678', 'empresa' => '', 'ciudad' => 'CDMX'];
    }

    private function producto(): Producto
    {
        return Producto::where('activo', true)->where('stock', '>', 5)->first();
    }

    public function test_checkout_en_modo_simulacion_crea_pedido_pagado(): void
    {
        config(['services.paypal.client_id' => null, 'services.paypal.secret' => null]);
        Mail::fake();
        $p = $this->producto();
        $stock = $p->stock;

        $this->get('/checkout')->assertOk()->assertSee('Modo simulación de PayPal');

        $orden = $this->postJson('/checkout/orden', $this->cliente() + ['items' => [['producto_id' => $p->id, 'cantidad' => 2]]])
            ->assertOk()->assertJsonPath('modo', 'simulacion')->json();
        $esperado = round(round($p->precio * 2, 2) * 1.16, 2);
        $this->assertEqualsWithDelta($esperado, $orden['total'], 0.01);

        $r = $this->postJson('/checkout/capturar', ['orden_id' => $orden['id']])->assertOk();

        $pedido = Pedido::where('metodo_pago', 'paypal')->latest('id')->first();
        $this->assertSame('en_proceso', $pedido->estado);
        $this->assertEqualsWithDelta($esperado, (float) $pedido->total, 0.01);
        $this->assertSame($stock - 2, $p->fresh()->stock);
        $this->assertSame('completado', Pago::where('orden_id', $orden['id'])->value('estado'));
        Mail::assertSent(ComverzaMail::class, fn ($m) => $m->hasTo('ana.compras@example.com'));

        // Página de agradecimiento (URL firmada) y reintento idempotente
        $this->get($r->json('redirect'))->assertOk()->assertSee($pedido->folio);
        $this->postJson('/checkout/capturar', ['orden_id' => $orden['id']])->assertOk();
        $this->assertSame(1, Pedido::where('metodo_pago', 'paypal')->count());
    }

    public function test_checkout_valida_datos_stock_y_sesion(): void
    {
        config(['services.paypal.client_id' => null]);
        $p = $this->producto();

        $this->postJson('/checkout/orden', ['nombre' => 'A1', 'email' => 'x', 'telefono' => '123', 'items' => []])
            ->assertStatus(422)->assertJsonValidationErrors(['nombre', 'email', 'telefono', 'items']);

        $this->postJson('/checkout/orden', $this->cliente() + ['items' => [['producto_id' => $p->id, 'cantidad' => $p->stock + 1]]])
            ->assertStatus(422)->assertJsonValidationErrors(['items.0.cantidad']);

        // Una orden de otra sesión no se puede capturar
        $this->postJson('/checkout/capturar', ['orden_id' => 'SIM-AJENA'])->assertForbidden();
        $this->get('/checkout/gracias/1')->assertForbidden();   // sin firma
    }

    public function test_checkout_con_paypal_sandbox_real(): void
    {
        config(['services.paypal.client_id' => 'cliente-sandbox', 'services.paypal.secret' => 'secreto', 'services.paypal.mode' => 'sandbox']);
        Mail::fake();
        $p = $this->producto();
        $total = round(round($p->precio * 1, 2) * 1.16, 2);

        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'tok', 'expires_in' => 32000]),
            'api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response(['id' => '5O190127TN364715T', 'status' => 'CREATED'], 201),
            'api-m.sandbox.paypal.com/v2/checkout/orders/5O190127TN364715T/capture' => Http::response([
                'id' => '5O190127TN364715T', 'status' => 'COMPLETED',
                'payer' => ['email_address' => 'sb-buyer@personal.example.com'],
                'purchase_units' => [['payments' => ['captures' => [[
                    'id' => '3C679366HH908993F', 'status' => 'COMPLETED',
                    'amount' => ['currency_code' => 'MXN', 'value' => number_format($total, 2, '.', '')],
                ]]]]],
            ], 201),
        ]);

        $this->get('/checkout')->assertOk()->assertSee('client-id=cliente-sandbox', false);

        $this->postJson('/checkout/orden', $this->cliente() + ['items' => [['producto_id' => $p->id, 'cantidad' => 1]]])
            ->assertOk()->assertJsonPath('id', '5O190127TN364715T')->assertJsonPath('modo', 'sandbox');

        Http::assertSent(fn ($req) => str_contains($req->url(), '/v2/checkout/orders') && ! str_contains($req->url(), 'capture')
            && $req['purchase_units'][0]['amount']['value'] === number_format($total, 2, '.', ''));

        $this->postJson('/checkout/capturar', ['orden_id' => '5O190127TN364715T'])->assertOk();

        $pago = Pago::where('orden_id', '5O190127TN364715T')->first();
        $this->assertSame('completado', $pago->estado);
        $this->assertSame('3C679366HH908993F', $pago->captura_id);
        $this->assertSame('sb-buyer@personal.example.com', $pago->pagador_email);
        $this->assertNotNull($pago->pedido_id);
    }

    public function test_captura_con_monto_distinto_no_registra_pedido(): void
    {
        config(['services.paypal.client_id' => 'c', 'services.paypal.secret' => 's', 'services.paypal.mode' => 'sandbox']);
        $p = $this->producto();

        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            '*/v2/checkout/orders' => Http::response(['id' => 'ORDEN-X'], 201),
            '*/v2/checkout/orders/ORDEN-X/capture' => Http::response([
                'status' => 'COMPLETED',
                'purchase_units' => [['payments' => ['captures' => [['id' => 'CAP', 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'MXN', 'value' => '1.00']]]]]],
            ], 201),
        ]);

        $this->postJson('/checkout/orden', $this->cliente() + ['items' => [['producto_id' => $p->id, 'cantidad' => 1]]])->assertOk();
        $this->postJson('/checkout/capturar', ['orden_id' => 'ORDEN-X'])->assertStatus(422);

        $this->assertSame('fallido', Pago::where('orden_id', 'ORDEN-X')->value('estado'));
        $this->assertSame(0, Pedido::where('metodo_pago', 'paypal')->count());
    }
}
