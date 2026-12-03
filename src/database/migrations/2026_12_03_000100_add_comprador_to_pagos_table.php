<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Compras con cuenta: cada pago queda ligado al usuario (rol «Cliente») que lo hizo,
 * para mostrarle su historial y sus comprobantes en «Mi cuenta».
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('pedido_id')
                ->constrained('users')->nullOnDelete();
        });

        // Rol de compradores del sitio público (sin permisos del panel)
        Role::firstOrCreate(['name' => 'Cliente', 'guard_name' => 'web']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
