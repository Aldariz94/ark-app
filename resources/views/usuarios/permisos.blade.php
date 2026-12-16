@extends('layouts.interno')

@section('titulo', 'Permisos')
@section('encabezado', 'Permisos de '.$usuario->nombre)

@section('cuerpo')
<section class="tarjeta tarjeta-formulario">
    <p class="ayuda">{{ $usuario->email }} · {{ $usuario->cargo ?: 'Sin cargo' }}</p>
    <form method="POST" action="{{ route('usuarios.permisos.guardar', $usuario) }}" class="formulario" novalidate>
        @csrf
        @method('PUT')

        @include('usuarios._perfil', ['usuario' => $usuario])

        @if ($errors->any())
            <div class="aviso aviso-error" role="alert">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <p class="ayuda">Al guardar se cierran las sesiones abiertas de esta persona (salvo la suya, si se edita a sí misma).</p>
        <div class="botones">
            <button type="submit" class="boton boton-auto">Guardar permisos</button>
            <a class="boton boton-secundario boton-auto" href="{{ route('usuarios.index') }}">Cancelar</a>
        </div>
    </form>
</section>
@endsection
