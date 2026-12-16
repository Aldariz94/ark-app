@extends('layouts.invitado')

@section('titulo', 'Verificación en dos pasos')
@section('encabezado', 'Verificación en dos pasos')

@section('cuerpo')
<form method="POST" action="{{ route('two-factor.login.store') }}" class="formulario" novalidate>
    @csrf
    <div class="campo">
        <label for="code">Código de su aplicación autenticadora</label>
        <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" required autofocus>
    </div>

    @if ($errors->any())
        <p class="aviso aviso-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <button type="submit" class="boton">Verificar</button>
</form>

<details class="detalle">
    <summary>Usar un código de recuperación</summary>
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="formulario" novalidate>
        @csrf
        <div class="campo">
            <label for="recovery_code">Código de recuperación</label>
            <input id="recovery_code" name="recovery_code" type="text" autocomplete="off" autocapitalize="none" spellcheck="false">
        </div>
        <button type="submit" class="boton boton-secundario">Verificar con código de recuperación</button>
    </form>
</details>
@endsection
