@extends('layouts.interno')

@section('titulo', 'Cambiar contraseña')
@section('encabezado', 'Cambiar contraseña')

@section('cuerpo')
@if ($obligatorio)
    <p class="aviso aviso-info" role="status">Debe cambiar su contraseña temporal antes de continuar.</p>
@endif

<section class="tarjeta tarjeta-formulario">
    <form method="POST" action="{{ route('cuenta.clave.guardar') }}" class="formulario" novalidate>
        @csrf
        <div class="campo">
            <label for="clave_actual">Contraseña actual</label>
            <input id="clave_actual" name="clave_actual" type="password" autocomplete="current-password" required>
        </div>
        <div class="campo">
            <label for="clave_nueva">Contraseña nueva</label>
            <input id="clave_nueva" name="clave_nueva" type="password" autocomplete="new-password" minlength="{{ config('ark.clave_minimo') }}" required>
            <p class="ayuda">Mínimo {{ config('ark.clave_minimo') }} caracteres. Use una frase larga que no use en otro sitio.</p>
        </div>
        <div class="campo">
            <label for="clave_nueva_confirmation">Repita la contraseña nueva</label>
            <input id="clave_nueva_confirmation" name="clave_nueva_confirmation" type="password" autocomplete="new-password" required>
        </div>

        @if ($errors->any())
            <div class="aviso aviso-error" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <button type="submit" class="boton">Guardar contraseña</button>
    </form>
</section>
@endsection
