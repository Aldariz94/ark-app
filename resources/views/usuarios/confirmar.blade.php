@extends('layouts.interno')

@section('titulo', $def['titulo'])
@section('encabezado', $def['titulo'])

@section('cuerpo')
<section class="tarjeta tarjeta-formulario">
    <p><strong>{{ $usuario->nombre }}</strong><br><span class="ayuda">{{ $usuario->email }} · {{ $usuario->perfil }}</span></p>
    <p>{{ $def['texto'] }}</p>

    <form method="POST" action="{{ route('usuarios.ejecutar', [$usuario, $accion]) }}" class="formulario">
        @csrf
        <div class="botones">
            <button type="submit" class="boton boton-auto {{ $def['peligro'] ? 'boton-peligro' : '' }}">{{ $def['boton'] }}</button>
            <a class="boton boton-secundario boton-auto" href="{{ route('usuarios.index') }}">Cancelar</a>
        </div>
    </form>
</section>
@endsection
