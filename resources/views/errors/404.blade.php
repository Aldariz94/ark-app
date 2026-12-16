@extends('layouts.invitado')

@section('titulo', 'Página no encontrada')
@section('encabezado', 'Página no encontrada')

@section('cuerpo')
<p>La página que busca no existe.</p>
<p><a href="{{ url('/') }}">Volver al inicio</a></p>
@endsection
