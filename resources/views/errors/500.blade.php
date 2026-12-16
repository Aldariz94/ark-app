@extends('layouts.invitado')

@section('titulo', 'Error del sistema')
@section('encabezado', 'Error del sistema')

@section('cuerpo')
<p>Ocurrió un problema. Intente nuevamente más tarde.</p>
<p><a href="{{ url('/') }}">Volver al inicio</a></p>
@endsection
