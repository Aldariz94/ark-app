@extends('layouts.base')

@section('clase-body', 'interno')

@section('contenido')
<header class="barra">
    <div class="barra-marca">
        <div class="logo logo-chico" aria-hidden="true">LOGO</div>
        <span class="marca-nombre">A.R.K.</span>
    </div>
    <nav class="barra-nav" aria-label="Cuenta">
        @can('users.view')
            <a href="{{ route('usuarios.index') }}" @if (request()->routeIs('usuarios.*')) aria-current="page" @endif>Usuarios</a>
        @endcan
        <span class="barra-usuario">{{ auth()->user()->nombre }} · {{ auth()->user()->perfil }}</span>
        <a href="{{ route('cuenta.seguridad') }}">Seguridad</a>
        <a href="{{ route('cuenta.clave') }}">Contraseña</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="enlace">Salir</button>
        </form>
    </nav>
</header>

<main class="contenido @yield('ancho')">
    <h1>@yield('encabezado')</h1>
    @if (session('estado'))
        <p class="aviso aviso-ok" role="status">{{ session('estado') }}</p>
    @endif
    @yield('cuerpo')
</main>
@endsection
