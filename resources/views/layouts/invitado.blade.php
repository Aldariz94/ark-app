@extends('layouts.base')

@section('clase-body', 'invitado')

@section('contenido')
<main class="tarjeta-centrada">
    <header class="marca">
        <div class="logo" aria-hidden="true">LOGO</div>
        <div>
            <p class="marca-nombre">A.R.K.</p>
            <p class="marca-sub">Accompaniment, Record &amp; Knowledge System</p>
        </div>
    </header>

    <section class="tarjeta">
        <h1>@yield('encabezado')</h1>
        @if (session('estado'))
            <p class="aviso aviso-info" role="status">{{ session('estado') }}</p>
        @endif
        @yield('cuerpo')
    </section>

    <p class="pie">Acceso restringido. Toda la actividad queda registrada.</p>
</main>
@endsection
