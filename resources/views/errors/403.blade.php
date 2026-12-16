@extends('layouts.invitado')

@section('titulo', 'Acceso no permitido')
@section('encabezado', 'Acceso no permitido')

@section('cuerpo')
<p>No tiene permiso para ver esta página.</p>
<p><a href="{{ url('/') }}">Volver al inicio</a></p>
@endsection
