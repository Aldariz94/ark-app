@extends('layouts.invitado')

@section('titulo', 'Sistema en mantenimiento')
@section('encabezado', 'Sistema en mantenimiento')

@section('cuerpo')
<p>Volveremos en unos minutos.</p>
<p><a href="{{ url('/') }}">Volver al inicio</a></p>
@endsection
