<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\User;
use App\Support\Autenticidad;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutenticidadTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected $seeder = DatabaseSeeder::class;

    private function admin(): User
    {
        return User::where('email', 'admin@comverza.com')->first();
    }

    public function test_cada_producto_tiene_un_codigo_unico(): void
    {
        $codigos = Producto::pluck('codigo_verificacion');
        $this->assertGreaterThan(0, $codigos->count());
        $this->assertSame($codigos->count(), $codigos->unique()->count());
        $codigos->each(fn ($c) => $this->assertMatchesRegularExpression(Autenticidad::PATRON, $c));

        // Los productos nuevos también reciben uno automáticamente
        $nuevo = Producto::create(['sku' => 'TEST-1', 'nombre' => 'Producto de prueba', 'categoria_id' => Categoria::first()->id, 'precio' => 10]);
        $this->assertMatchesRegularExpression(Autenticidad::PATRON, $nuevo->codigo_verificacion);
    }

    public function test_codigo_valido_confirma_autenticidad_y_cuenta_consultas(): void
    {
        $p = Producto::where('activo', true)->first();

        $this->get("/verificar/{$p->codigo_verificacion}")->assertOk()
            ->assertSee('Producto auténtico COMVERZA')->assertSee($p->nombre)->assertSee($p->sku)
            ->assertSee('Esta es la primera');
        $this->assertSame(1, $p->fresh()->verificaciones);

        // Recargar en la misma sesión no suma; otra persona (sesión nueva) sí
        $this->get("/verificar/{$p->codigo_verificacion}")->assertOk();
        $this->assertSame(1, $p->fresh()->verificaciones);
        $this->flushSession();
        $this->get("/verificar/{$p->codigo_verificacion}")->assertOk()->assertDontSee('Esta es la primera');
        $this->assertSame(2, $p->fresh()->verificaciones);
    }

    public function test_el_codigo_se_acepta_en_minusculas_o_sin_guiones(): void
    {
        $p = Producto::first();
        $sinGuiones = strtolower(str_replace('-', '', $p->codigo_verificacion));

        $this->get("/verificar/{$sinGuiones}")->assertRedirect("/verificar/{$p->codigo_verificacion}");
        $this->get('/verificar?codigo='.urlencode(' '.strtolower($p->codigo_verificacion).' '))
            ->assertRedirect("/verificar/{$p->codigo_verificacion}");
    }

    public function test_codigo_falso_no_se_reconoce(): void
    {
        $this->get('/verificar/CVZ-AAAA-BBBB-CCCC')->assertNotFound()->assertSee('Código no reconocido');
        $this->get('/verificar/'.Producto::first()->sku)->assertNotFound()->assertSee('Código no reconocido');
        $this->get('/verificar?codigo=<script>alert(1)</script>')->assertNotFound()->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/verificar')->assertOk()->assertSee('Ingresa el código');
    }

    public function test_producto_inactivo_se_muestra_como_descontinuado(): void
    {
        $p = Producto::first();
        $p->update(['activo' => false]);

        $this->get("/verificar/{$p->codigo_verificacion}")->assertOk()->assertSee('Producto descontinuado');
    }

    public function test_el_qr_usa_la_direccion_configurada_para_el_celular(): void
    {
        $p = Producto::first();

        config(['services.verificacion.url' => null]);
        $this->assertSame(url("/verificar/{$p->codigo_verificacion}"), Autenticidad::url($p));

        config(['services.verificacion.url' => 'http://192.168.1.20:8082/']);
        $this->assertSame("http://192.168.1.20:8082/verificar/{$p->codigo_verificacion}", Autenticidad::url($p));
    }

    public function test_la_api_publica_no_expone_los_codigos(): void
    {
        $codigo = Producto::first()->codigo_verificacion;
        $this->getJson('/api/v1/productos')->assertOk()->assertDontSee($codigo)->assertDontSee('codigo_verificacion');
    }

    public function test_panel_muestra_qr_etiquetas_y_regenera_codigo(): void
    {
        $p = Producto::first();
        $viejo = $p->codigo_verificacion;

        $this->actingAs($this->admin())->get("/panel/productos/{$p->id}")->assertOk()->assertSee($viejo)->assertSee('Etiquetas PDF');

        $svg = $this->actingAs($this->admin())->get("/panel/productos/{$p->id}/qr")->assertOk();
        $this->assertStringContainsString('image/svg+xml', $svg->headers->get('content-type'));

        $pdf = $this->actingAs($this->admin())->get("/panel/productos/{$p->id}/etiquetas?cantidad=6")->assertOk();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));
        $this->assertStringContainsString("etiquetas-{$p->sku}.pdf", $pdf->headers->get('content-disposition'));

        // Regenerar invalida el código anterior
        $this->actingAs($this->admin())->post("/panel/productos/{$p->id}/regenerar-codigo")->assertRedirect();
        $nuevo = $p->fresh()->codigo_verificacion;
        $this->assertNotSame($viejo, $nuevo);
        $this->get("/verificar/{$viejo}")->assertNotFound();
        $this->get("/verificar/{$nuevo}")->assertOk();
    }

    public function test_solo_quien_edita_productos_puede_regenerar(): void
    {
        $p = Producto::first();
        $cliente = User::where('email', 'cliente@comverza.com')->first();
        $sinPermiso = User::permission('productos.ver')->get()->first(fn ($u) => ! $u->can('productos.editar'));

        $this->post("/panel/productos/{$p->id}/regenerar-codigo")->assertRedirect('/login');
        $this->actingAs($cliente)->post("/panel/productos/{$p->id}/regenerar-codigo")->assertRedirect('/mi-cuenta');
        if ($sinPermiso) {
            $this->actingAs($sinPermiso)->post("/panel/productos/{$p->id}/regenerar-codigo")->assertForbidden();
        }
        $this->assertSame($p->codigo_verificacion, $p->fresh()->codigo_verificacion);
    }
}
