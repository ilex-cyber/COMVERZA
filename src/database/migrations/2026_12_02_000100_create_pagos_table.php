<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pagos en línea (PayPal) del checkout público.
 *
 * Un pago nace «creado» cuando se genera la orden en PayPal y pasa a
 * «completado» al capturarse; solo entonces se registra el pedido.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->enum('metodo_pago', ['transferencia', 'tarjeta', 'efectivo', 'credito', 'paypal'])
                ->default('transferencia')->change();
        });

        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->nullable()->constrained('pedidos')->nullOnDelete();
            $table->string('proveedor', 20)->default('paypal');
            $table->enum('modo', ['sandbox', 'live', 'simulacion'])->default('sandbox');
            $table->string('orden_id', 60)->unique();      // id de la orden en PayPal
            $table->string('captura_id', 60)->nullable();  // id de la transacción capturada
            $table->enum('estado', ['creado', 'completado', 'fallido'])->default('creado')->index();
            $table->string('moneda', 3)->default('MXN');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('iva', 12, 2);
            $table->decimal('monto', 12, 2);
            $table->string('pagador_email', 150)->nullable();
            $table->json('cliente');                       // datos capturados en el checkout
            $table->json('items');                         // [{producto_id, cantidad, precio}]
            $table->json('respuesta')->nullable();         // respuesta de la captura (auditoría)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');

        Schema::table('pedidos', function (Blueprint $table) {
            $table->enum('metodo_pago', ['transferencia', 'tarjeta', 'efectivo', 'credito'])
                ->default('transferencia')->change();
        });
    }
};
