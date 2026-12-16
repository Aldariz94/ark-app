@extends('layouts.interno')

@section('titulo', 'Panel')
@section('encabezado', 'Panel')

@section('cuerpo')
<section class="tarjeta">
    <h2>Sesión iniciada</h2>
    <p>{{ $usuario->nombre }}<br><span class="ayuda">{{ $usuario->cargo ?: '—' }} · {{ $usuario->perfil }}</span></p>
    <p class="ayuda">Esta es la base del sistema real (parte 1: acceso seguro). Las secciones de casos, estudiantes y usuarios se incorporan en las siguientes partes.</p>
</section>

<section class="tarjeta">
    <h2>Sus permisos</h2>
    <ul class="permisos">
        @foreach ($catalogo as $clave => $nombre)
            <li class="{{ $usuario->tienePermiso($clave) ? 'si' : 'no' }}">
                <span aria-hidden="true">{{ $usuario->tienePermiso($clave) ? '✓' : '—' }}</span>
                {{ $nombre }}
                <span class="visualmente-oculto">{{ $usuario->tienePermiso($clave) ? '(concedido)' : '(no concedido)' }}</span>
            </li>
        @endforeach
    </ul>
</section>
@endsection
