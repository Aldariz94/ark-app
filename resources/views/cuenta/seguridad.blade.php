@extends('layouts.interno')

@section('titulo', 'Seguridad de la cuenta')
@section('encabezado', 'Seguridad de la cuenta')

@section('cuerpo')
<section class="tarjeta tarjeta-formulario">
    <h2>Verificación en dos pasos</h2>

    @if ($confirmado)
        <p class="aviso aviso-ok">Activada. Cada ingreso pide un código de su aplicación autenticadora.</p>
        <p class="ayuda">Si pierde el teléfono o los códigos de recuperación, solicite al administrador que reinicie su segundo factor.</p>

    @elseif (! $iniciado)
        <p class="aviso aviso-info" role="status">Es obligatoria para usar el sistema.</p>
        <p>Necesitará una aplicación autenticadora en su teléfono (por ejemplo, Google Authenticator, Microsoft Authenticator o Aegis).</p>
        <form method="POST" action="{{ url('/user/two-factor-authentication') }}" class="formulario">
            @csrf
            <button type="submit" class="boton">Comenzar la configuración</button>
        </form>

    @else
        <ol class="pasos">
            <li>Abra su aplicación autenticadora y escanee este código QR.
                <div class="qr" role="img" aria-label="Código QR para la aplicación autenticadora">{!! preg_replace('/^<\?xml.*?\?>\s*/s', '', $qr) !!}</div>
                <p class="ayuda">¿No puede escanearlo? Ingrese esta clave a mano: <code>{{ $secreto }}</code></p>
            </li>
            <li>Guarde estos <strong>códigos de recuperación</strong> en un lugar seguro, fuera de este equipo. Cada uno sirve una sola vez si pierde el teléfono.
                <ul class="codigos">
                    @foreach ($codigos as $codigo)
                        <li><code>{{ $codigo }}</code></li>
                    @endforeach
                </ul>
            </li>
            <li>Escriba el código de 6 dígitos que muestra la aplicación para confirmar.
                <form method="POST" action="{{ url('/user/confirmed-two-factor-authentication') }}" class="formulario" novalidate>
                    @csrf
                    <div class="campo">
                        <label for="code">Código de 6 dígitos</label>
                        <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" required>
                    </div>
                    @if ($errors->any())
                        <p class="aviso aviso-error" role="alert">{{ $errors->first() }}</p>
                    @endif
                    <button type="submit" class="boton">Confirmar y activar</button>
                </form>
            </li>
        </ol>
    @endif
</section>
@endsection
