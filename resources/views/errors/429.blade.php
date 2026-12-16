@extends('layouts.invitado')

@section('titulo', 'Demasiados intentos')
@section('encabezado', 'Demasiados intentos')

@section('cuerpo')
<p>Se superó el límite de intentos. Espere unos minutos e intente nuevamente.</p>
<p><a href="{{ url('/') }}">Volver al inicio</a></p>
@endsection
