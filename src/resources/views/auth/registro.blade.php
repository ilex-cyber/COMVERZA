@extends('layouts.auth')
@section('title', 'Crear cuenta')
@section('content')
    <h1>Crea tu cuenta</h1>
    <p>Con tu cuenta puedes comprar en línea con PayPal y descargar tus comprobantes de pago.</p>

    @if ($errors->any())
        <div class="alert alert-error">Revisa los datos marcados en rojo.</div>
    @endif

    <form method="POST" action="{{ route('registro.guardar') }}" class="js-validate">
        @csrf
        <x-campo name="name" label="Nombre completo" required minlength="3" maxlength="100" placeholder="Tu nombre" />
        <x-campo name="email" label="Correo electrónico" type="email" required maxlength="150" placeholder="tu@correo.com" />
        <x-campo name="telefono" label="Teléfono" type="tel" required pattern="\d{10}" patron="Escribe 10 dígitos, sin espacios." maxlength="10" placeholder="10 dígitos" />
        <div class="field {{ $errors->has('password') ? 'has-error' : '' }}">
            <label for="f_password">Contraseña <span class="req">*</span></label>
            <div class="pw-wrap">
                <input id="f_password" type="password" name="password" required minlength="8" maxlength="100"
                       pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}" data-nombre="La contraseña"
                       data-patron="Debe incluir mayúsculas, minúsculas y números." data-password-meter autocomplete="new-password">
                <button type="button" data-toggle-password>Ver</button>
            </div>
            <div class="pw-meter"><span></span></div>
            <div class="hint">Mínimo 8 caracteres, mayúsculas, minúsculas y números.</div>
            @error('password')<div class="error">⚠ {{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="f_pc">Confirmar contraseña <span class="req">*</span></label>
            <input id="f_pc" type="password" name="password_confirmation" required data-nombre="La confirmación" autocomplete="new-password">
        </div>
        <button class="btn btn-yellow" type="submit">Crear cuenta →</button>
    </form>

    <p class="auth-switch">¿Ya tienes cuenta? <a class="link" href="{{ route('login') }}">Inicia sesión</a></p>
@endsection
