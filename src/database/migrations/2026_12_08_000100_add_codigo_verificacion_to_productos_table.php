<?php

use App\Support\Autenticidad;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->string('codigo_verificacion', 20)->nullable()->unique()->after('sku');
            $table->unsignedInteger('verificaciones')->default(0)->after('activo');
            $table->timestamp('verificado_en')->nullable()->after('verificaciones');
        });

        // Productos existentes: se les asigna su código único.
        DB::table('productos')->whereNull('codigo_verificacion')->orderBy('id')->pluck('id')
            ->each(fn ($id) => DB::table('productos')->where('id', $id)
                ->update(['codigo_verificacion' => Autenticidad::generarCodigo()]));
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropUnique(['codigo_verificacion']);
            $table->dropColumn(['codigo_verificacion', 'verificaciones', 'verificado_en']);
        });
    }
};
