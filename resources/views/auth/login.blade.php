@extends('layouts.invitado')

@section('titulo', 'Ingreso')
@section('encabezado', 'Ingreso al sistema')

@section('cuerpo')
<form method="POST" action="{{ route('login.store') }}" class="formulario" novalidate>
    @csrf
    <div class="campo">
        <label for="email">Correo</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
    </div>
    <div class="campo">
        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
    </div>

    @if ($errors->any())
        <p class="aviso aviso-error" role="alert">{{ $errors->first() }}</p>
    @endif

    <button type="submit" class="boton">Ingresar</button>
</form>
<p class="ayuda">¿Olvidó su contraseña o perdió su segundo factor? Solicite el reinicio al administrador del sistema.</p>
@endsection
