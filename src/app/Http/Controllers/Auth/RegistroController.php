<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Bitacora;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password as ReglaPassword;

/** Alta de cuentas de clientes para comprar en el sitio. */
class RegistroController extends Controller
{
    public function show()
    {
        return view('auth.registro');
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[\pL\s\.]+$/u'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'telefono' => ['required', 'digits:10'],
            'password' => ['required', 'confirmed', ReglaPassword::min(8)->letters()->mixedCase()->numbers()],
        ], [
            'name.regex' => 'El nombre solo puede contener letras y espacios.',
            'email.unique' => 'Ya existe una cuenta con este correo. Inicia sesión o recupera tu contraseña.',
            'telefono.digits' => 'El teléfono debe tener 10 dígitos.',
        ], ['name' => 'nombre']);

        $usuario = User::create($datos + ['activo' => true, 'puesto' => 'Cliente']);
        $usuario->assignRole(User::ROL_CLIENTE);

        Auth::login($usuario);
        $request->session()->regenerate();
        Bitacora::registrar('crear', 'usuarios', "Registro de cliente {$usuario->email} desde el sitio");

        return redirect()->intended(route('cuenta'))
            ->with('success', "¡Bienvenido, {$usuario->name}! Tu cuenta está lista.");
    }
}
