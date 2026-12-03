<?php

namespace Tests\Feature;

use App\Mail\ComverzaMail;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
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

    private function comprador(string $email = 'ana.compras@example.com'): User
    {
        $u = User::create(['name' => 'Ana López', 'email' => $email, 'password' => 'Secreta2026!', 'activo' => true]);
        $u->assignRole(User::ROL_CLIENTE);

        return $u;
    }

    private function datos(): array
    {
        return ['nombre' => 'Ana López', 'telefono' => '5512345678', 'empresa' => '', 'ciudad' => 'CDMX'];
    }

    private function producto(): Producto
    {
        return Producto::where('activo', true)->where('stock', '>', 5)->first();
    }

    /** Compra completa en modo simulación; devuelve el pedido creado. */
    private function comprar(User $u, int $cantidad = 2): Pedido
    {
        $p = $this->producto();
        $orden = $this->actingAs($u)->postJson('/checkout/orden', $this->datos() + ['items' => [['producto_id' => $p->id, 'cantidad' => $cantidad]]])
            ->assertOk()->json();
        $this->actingAs($u)->postJson('/checkout/capturar', ['orden_id' => $orden['id']])->assertOk();

        return Pago::where('orden_id', $orden['id'])->first()->pedido;
    }

    // ------------------------------------------------------- Inicio de sesión

    public function test_para_comprar_hay_que_iniciar_sesion(): void
    {
        $this->get('/checkout')->assertRedirect('/login');
        $this->postJson('/checkout/orden', $this->datos())->assertUnauthorized();
        $this->postJson('/checkout/capturar', ['orden_id' => 'X'])->assertUnauthorized();
        $this->get('/mi-cuenta')->assertRedirect('/login');
    }

    public function test_registro_de_cliente_y_regreso_al_checkout(): void
    {
        $this->get('/checkout');   // guarda /checkout como destino tras iniciar sesión

        $this->post('/registro', ['name' => 'A1', 'email' => 'admin@comverza.com', 'telefono' => '12', 'password' => 'corta', 'password_confirmation' => 'otra'])
            ->assertSessionHasErrors(['name', 'email', 'telefono', 'password']);

        $this->post('/registro', [
            'name' => 'Pedro Gómez', 'email' => 'pedro@example.com', 'telefono' => '5598765432',
            'password' => 'Segura2026', 'password_confirmation' => 'Segura2026',
        ])->assertRedirect('/checkout');

        $u = User::where('email', 'pedro@example.com')->first();
        $this->assertTrue($u->esCliente());
        $this->assertAuthenticatedAs($u);
        $this->get('/checkout')->assertOk()->assertSee('pedro@example.com');
    }

    public function test_cliente_entra_a_mi_cuenta_y_no_al_panel(): void
    {
        $this->comprador();
        $this->post('/login', ['email' => 'ana.compras@example.com', 'password' => 'Secreta2026!'])->assertRedirect('/mi-cuenta');
        $this->get('/panel')->assertRedirect('/mi-cuenta');
        $this->get('/panel/perfil')->assertRedirect('/mi-cuenta');
        $this->get('/login')->assertRedirect('/mi-cuenta');
    }

    // ------------------------------------------------------- Pago y comprobante

    public function test_checkout_en_modo_simulacion_crea_pedido_pagado(): void
    {
        config(['services.paypal.client_id' => null, 'services.paypal.secret' => null]);
        Mail::fake();
        $u = $this->comprador();
        $p = $this->producto();
        $stock = $p->stock;

        $this->actingAs($u)->get('/checkout')->assertOk()->assertSee('Modo simulación de PayPal');

        $orden = $this->actingAs($u)->postJson('/checkout/orden', $this->datos() + ['email' => 'otro@example.com', 'items' => [['producto_id' => $p->id, 'cantidad' => 2]]])
            ->assertOk()->assertJsonPath('modo', 'simulacion')->json();
        $esperado = round(round($p->precio * 2, 2) * 1.16, 2);
        $this->assertEqualsWithDelta($esperado, $orden['total'], 0.01);

        $r = $this->actingAs($u)->postJson('/checkout/capturar', ['orden_id' => $orden['id']])->assertOk();

        $pedido = Pedido::where('metodo_pago', 'paypal')->latest('id')->first();
        $pago = Pago::where('orden_id', $orden['id'])->first();
        $this->assertSame('en_proceso', $pedido->estado);
        $this->assertSame('ana.compras@example.com', $pedido->cliente->email);   // el correo es el de la cuenta
        $this->assertSame($u->id, $pago->user_id);
        $this->assertSame('completado', $pago->estado);
        $this->assertEqualsWithDelta($esperado, (float) $pedido->total, 0.01);
        $this->assertSame($stock - 2, $p->fresh()->stock);
        $this->assertSame('5512345678', $u->fresh()->telefono);
        Mail::assertSent(ComverzaMail::class, fn ($m) => $m->hasTo('ana.compras@example.com'));

        // Página de la compra y reintento idempotente
        $this->actingAs($u)->get($r->json('redirect'))->assertOk()->assertSee($pedido->folio)->assertSee('Descargar comprobante');
        $this->actingAs($u)->postJson('/checkout/capturar', ['orden_id' => $orden['id']])->assertOk();
        $this->assertSame(1, Pedido::where('metodo_pago', 'paypal')->count());
    }

    public function test_mi_cuenta_y_comprobante_solo_para_su_dueno(): void
    {
        config(['services.paypal.client_id' => null]);
        Mail::fake();
        $ana = $this->comprador();
        $pedido = $this->comprar($ana);

        $this->actingAs($ana)->get('/mi-cuenta')->assertOk()->assertSee($pedido->folio)->assertSee('Comprobante');

        $pdf = $this->actingAs($ana)->get("/mi-cuenta/compras/{$pedido->id}/comprobante")->assertOk();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringContainsString("comprobante-{$pedido->folio}.pdf", $pdf->headers->get('content-disposition'));

        // Otro cliente no puede ver ni descargar compras ajenas
        $otro = $this->comprador('otro@example.com');
        $this->actingAs($otro)->get("/mi-cuenta/compras/{$pedido->id}/comprobante")->assertNotFound();
        $this->actingAs($otro)->get("/mi-cuenta/compras/{$pedido->id}")->assertNotFound();
        $this->actingAs($otro)->get('/mi-cuenta')->assertOk()->assertDontSee($pedido->folio);

        // El personal con permiso de pedidos sí (botón en el panel)
        $admin = User::where('email', 'admin@comverza.com')->first();
        $this->actingAs($admin)->get("/panel/pedidos/{$pedido->id}")->assertOk()->assertSee('Comprobante de pago');
        $this->actingAs($admin)->get("/mi-cuenta/compras/{$pedido->id}/comprobante")->assertOk();
    }

    public function test_checkout_valida_datos_stock_y_dueno_de_la_orden(): void
    {
        config(['services.paypal.client_id' => null]);
        $u = $this->comprador();
        $p = $this->producto();

        $this->actingAs($u)->postJson('/checkout/orden', ['nombre' => 'A1', 'telefono' => '123', 'items' => []])
            ->assertStatus(422)->assertJsonValidationErrors(['nombre', 'telefono', 'items']);

        $this->actingAs($u)->postJson('/checkout/orden', $this->datos() + ['items' => [['producto_id' => $p->id, 'cantidad' => $p->stock + 1]]])
            ->assertStatus(422)->assertJsonValidationErrors(['items.0.cantidad']);

        // La orden de otra cuenta no se puede capturar
        $orden = $this->actingAs($u)->postJson('/checkout/orden', $this->datos() + ['items' => [['producto_id' => $p->id, 'cantidad' => 1]]])->json('id');
        $otro = $this->comprador('otro@example.com');
        $this->actingAs($otro)->postJson('/checkout/capturar', ['orden_id' => $orden])->assertForbidden();
    }

    public function test_checkout_con_paypal_sandbox_real(): void
    {
        config(['services.paypal.client_id' => 'cliente-sandbox', 'services.paypal.secret' => 'secreto', 'services.paypal.mode' => 'sandbox']);
        Mail::fake();
        $u = $this->comprador();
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

        $this->actingAs($u)->get('/checkout')->assertOk()->assertSee('client-id=cliente-sandbox', false);

        $this->actingAs($u)->postJson('/checkout/orden', $this->datos() + ['items' => [['producto_id' => $p->id, 'cantidad' => 1]]])
            ->assertOk()->assertJsonPath('id', '5O190127TN364715T')->assertJsonPath('modo', 'sandbox');

        Http::assertSent(fn ($req) => str_contains($req->url(), '/v2/checkout/orders') && ! str_contains($req->url(), 'capture')
            && $req['purchase_units'][0]['amount']['value'] === number_format($total, 2, '.', ''));

        $this->actingAs($u)->postJson('/checkout/capturar', ['orden_id' => '5O190127TN364715T'])->assertOk();

        $pago = Pago::where('orden_id', '5O190127TN364715T')->first();
        $this->assertSame('completado', $pago->estado);
        $this->assertSame('3C679366HH908993F', $pago->captura_id);
        $this->assertSame('sb-buyer@personal.example.com', $pago->pagador_email);
        $this->assertNotNull($pago->pedido_id);
    }

    public function test_captura_con_monto_distinto_no_registra_pedido(): void
    {
        config(['services.paypal.client_id' => 'c', 'services.paypal.secret' => 's', 'services.paypal.mode' => 'sandbox']);
        $u = $this->comprador();
        $p = $this->producto();

        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            '*/v2/checkout/orders' => Http::response(['id' => 'ORDEN-X'], 201),
            '*/v2/checkout/orders/ORDEN-X/capture' => Http::response([
                'status' => 'COMPLETED',
                'purchase_units' => [['payments' => ['captures' => [['id' => 'CAP', 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'MXN', 'value' => '1.00']]]]]],
            ], 201),
        ]);

        $this->actingAs($u)->postJson('/checkout/orden', $this->datos() + ['items' => [['producto_id' => $p->id, 'cantidad' => 1]]])->assertOk();
        $this->actingAs($u)->postJson('/checkout/capturar', ['orden_id' => 'ORDEN-X'])->assertStatus(422);

        $this->assertSame('fallido', Pago::where('orden_id', 'ORDEN-X')->value('estado'));
        $this->assertSame(0, Pedido::where('metodo_pago', 'paypal')->count());
    }
}
