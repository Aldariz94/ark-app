@extends('layouts.interno')

@php($editando = $usuario !== null)

@section('titulo', $editando ? 'Editar usuario' : 'Nuevo usuario')
@section('encabezado', $editando ? 'Editar datos de '.$usuario->nombre : 'Nuevo usuario')

@section('cuerpo')
<section class="tarjeta tarjeta-formulario">
    <form method="POST" action="{{ $editando ? route('usuarios.actualizar', $usuario) : route('usuarios.guardar') }}" class="formulario" novalidate>
        @csrf
        @if ($editando) @method('PUT') @endif

        <div class="campo">
            <label for="nombres">Nombres</label>
            <input id="nombres" name="nombres" type="text" value="{{ old('nombres', $usuario?->nombres) }}" maxlength="120" autocomplete="off" required autofocus>
        </div>
        <div class="fila-campos">
            <div class="campo">
                <label for="apellido1">Primer apellido</label>
                <input id="apellido1" name="apellido1" type="text" value="{{ old('apellido1', $usuario?->apellido1) }}" maxlength="80" autocomplete="off" required>
            </div>
            <div class="campo">
                <label for="apellido2">Segundo apellido <span class="ayuda">(opcional)</span></label>
                <input id="apellido2" name="apellido2" type="text" value="{{ old('apellido2', $usuario?->apellido2) }}" maxlength="80" autocomplete="off">
            </div>
        </div>
        <div class="campo">
            <label for="email">Correo (es su usuario de ingreso)</label>
            <input id="email" name="email" type="email" value="{{ old('email', $usuario?->email) }}" maxlength="190" autocomplete="off" autocapitalize="none" spellcheck="false" required>
            @if ($editando) <p class="ayuda">Si cambia el correo se cerrarán sus sesiones abiertas.</p> @endif
        </div>
        <div class="campo">
            <label for="cargo">Cargo <span class="ayuda">(opcional)</span></label>
            <input id="cargo" name="cargo" type="text" value="{{ old('cargo', $usuario?->cargo) }}" maxlength="120" autocomplete="off">
        </div>

        @unless ($editando)
            @can('permissions.manage')
                @include('usuarios._perfil', ['usuario' => null])
            @else
                <p class="aviso aviso-info">La cuenta se crea con el perfil <strong>Inspector / Informante</strong>. Quien tenga el permiso "Cambiar permisos" puede ajustarlo después.</p>
            @endcan
            <p class="ayuda">Se genera una contraseña temporal que verá una sola vez. En su primer ingreso deberá cambiarla y configurar el segundo factor.</p>
        @endunless

        @if ($errors->any())
            <div class="aviso aviso-error" role="alert">
                @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <div class="botones">
            <button type="submit" class="boton boton-auto">{{ $editando ? 'Guardar cambios' : 'Crear usuario' }}</button>
            <a class="boton boton-secundario boton-auto" href="{{ route('usuarios.index') }}">Cancelar</a>
        </div>
    </form>
</section>
@endsection
