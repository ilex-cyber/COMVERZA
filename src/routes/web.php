<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Panel;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\VerificacionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Sitio público
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/servicios', [SiteController::class, 'servicios'])->name('servicios');
Route::get('/plataforma', [SiteController::class, 'plataforma'])->name('plataforma');
Route::get('/catalogo', [SiteController::class, 'catalogo'])->name('catalogo');
Route::get('/contacto', [SiteController::class, 'contacto'])->name('contacto');
Route::post('/contacto', [SiteController::class, 'enviarContacto'])
    ->middleware('throttle:5,1')->name('contacto.enviar');

// Verificación de autenticidad: el QR de cada producto abre /verificar/{código}.
Route::get('/verificar', [VerificacionController::class, 'index'])
    ->middleware('throttle:30,1')->name('verificar');
Route::get('/verificar/{codigo}', [VerificacionController::class, 'show'])
    ->middleware('throttle:30,1')->where('codigo', '[A-Za-z0-9\-]{1,40}')->name('verificar.codigo');

// Pago con PayPal (sandbox) y «Mi cuenta»: requieren iniciar sesión.
// El carrito vive en el navegador, así que se conserva al iniciar sesión.
Route::middleware(['auth', 'activo'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::post('/checkout/orden', [CheckoutController::class, 'crearOrden'])
        ->middleware('throttle:15,1')->name('checkout.orden');
    Route::post('/checkout/capturar', [CheckoutController::class, 'capturar'])
        ->middleware('throttle:15,1')->name('checkout.capturar');

    Route::get('/mi-cuenta', [CuentaController::class, 'index'])->name('cuenta');
    Route::get('/mi-cuenta/compras/{pedido}', [CuentaController::class, 'pedido'])->name('cuenta.pedido');
    Route::get('/mi-cuenta/compras/{pedido}/comprobante', [CuentaController::class, 'comprobante'])->name('cuenta.comprobante');
});

/*
|--------------------------------------------------------------------------
| Autenticación y recuperación de contraseña (autoservicio)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:6,1')->name('login.intento');

    Route::get('/registro', [RegistroController::class, 'show'])->name('registro');
    Route::post('/registro', [RegistroController::class, 'store'])->middleware('throttle:5,1')->name('registro.guardar');

    Route::get('/olvide-mi-contrasena', [PasswordController::class, 'solicitar'])->name('password.request');
    Route::post('/olvide-mi-contrasena', [PasswordController::class, 'enviarEnlace'])
        ->middleware('throttle:3,1')->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [PasswordController::class, 'formulario'])->name('password.reset');
    Route::post('/restablecer-contrasena', [PasswordController::class, 'restablecer'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Panel administrativo (RBAC)
|--------------------------------------------------------------------------
*/
Route::prefix('panel')->name('panel.')->middleware(['auth', 'activo', 'personal'])->group(function () {

    Route::get('/', [Panel\DashboardController::class, 'index'])
        ->middleware('permission:dashboard.ver')->name('dashboard');
    Route::get('/graficas', [Panel\DashboardController::class, 'graficas'])
        ->middleware('permission:dashboard.ver')->name('graficas');
    Route::get('/consola-api', [Panel\DashboardController::class, 'consolaApi'])
        ->middleware('permission:dashboard.ver')->name('consola-api');

    Route::resource('categorias', Panel\CategoriaController::class)->parameters(['categorias' => 'categoria'])->except('show');
    Route::resource('proveedores', Panel\ProveedorController::class)->parameters(['proveedores' => 'proveedor']);
    Route::resource('clientes', Panel\ClienteController::class);
    Route::resource('productos', Panel\ProductoController::class);
    Route::delete('productos/{producto}/imagenes/{imagen}', [Panel\ProductoController::class, 'eliminarImagen'])
        ->middleware('permission:productos.editar')->name('productos.imagenes.destroy');
    Route::get('productos/{producto}/qr', [Panel\ProductoController::class, 'qr'])
        ->middleware('permission:productos.ver')->name('productos.qr');
    Route::get('productos/{producto}/etiquetas', [Panel\ProductoController::class, 'etiquetas'])
        ->middleware('permission:productos.ver')->name('productos.etiquetas');
    Route::post('productos/{producto}/regenerar-codigo', [Panel\ProductoController::class, 'regenerarCodigo'])
        ->middleware('permission:productos.editar')->name('productos.regenerar-codigo');
    Route::resource('pedidos', Panel\PedidoController::class);
    Route::get('pedidos/{pedido}/pdf', [Panel\PedidoController::class, 'pdf'])
        ->middleware('permission:pedidos.ver')->name('pedidos.pdf');
    Route::post('pedidos/{pedido}/enviar', [Panel\PedidoController::class, 'enviar'])
        ->middleware('permission:pedidos.ver')->name('pedidos.enviar');
    Route::resource('banners', Panel\BannerController::class)->except('show');

    Route::get('mensajes', [Panel\MensajeController::class, 'index'])->middleware('permission:mensajes.ver')->name('mensajes.index');
    Route::get('mensajes/{mensaje}', [Panel\MensajeController::class, 'show'])->middleware('permission:mensajes.ver')->name('mensajes.show');
    Route::delete('mensajes/{mensaje}', [Panel\MensajeController::class, 'destroy'])->middleware('permission:mensajes.eliminar')->name('mensajes.destroy');

    // Reportes: PDF (DomPDF), Excel (PhpSpreadsheet) y envío por correo
    Route::middleware('permission:reportes.exportar')->group(function () {
        Route::get('reportes/productos.pdf', [Panel\ReporteController::class, 'productosPdf'])->name('reportes.productos.pdf');
        Route::get('reportes/ventas.pdf', [Panel\ReporteController::class, 'ventasPdf'])->name('reportes.ventas.pdf');
        Route::get('reportes/{tipo}.xlsx', [Panel\ReporteController::class, 'excel'])
            ->whereIn('tipo', ['productos', 'clientes', 'proveedores', 'pedidos'])->name('reportes.excel');
        Route::post('reportes/enviar', [Panel\ReporteController::class, 'enviar'])->name('reportes.enviar');
    });

    // Seguridad
    Route::resource('usuarios', Panel\UsuarioController::class)->except('show');
    Route::resource('roles', Panel\RolController::class)->parameters(['roles' => 'rol'])->except('show');
    Route::resource('permisos', Panel\PermisoController::class)->parameters(['permisos' => 'permiso'])->except('show');
    Route::get('bitacora', [Panel\BitacoraController::class, 'index'])->middleware('permission:bitacora.ver')->name('bitacora');

    Route::get('perfil', [Panel\PerfilController::class, 'edit'])->name('perfil');
    Route::put('perfil', [Panel\PerfilController::class, 'update'])->name('perfil.update');
    Route::put('perfil/password', [Panel\PerfilController::class, 'password'])->name('perfil.password');
});
