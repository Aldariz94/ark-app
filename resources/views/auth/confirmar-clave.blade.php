@extends('layouts.invitado')

@section('titulo', 'Confirmar contraseña')
@section('encabezado', 'Confirme su contraseña')

@section('cuerpo')
<p class="ayuda">Por seguridad, confirme su contraseña para continuar.</p>
<form method="POST" action="{{ route('password.confirm.store') }}" class="formulario" novalidate>
    @csrf
    <div class="campo">
        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required autofocus>
    </div>

    @if ($errors->any())
        <p class="aviso aviso-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <button type="submit" class="boton">Confirmar</button>
</form>
@endsection
