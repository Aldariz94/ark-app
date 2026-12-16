@extends('layouts.interno')

@section('titulo', 'Usuarios')
@section('encabezado', 'Usuarios y permisos')
@section('ancho', 'contenido-ancho')

@section('cuerpo')
@if ($credencial)
    <section class="aviso aviso-credencial" role="alert">
        <p><strong>{{ $credencial['motivo'] }}</strong> Entregue estos datos a {{ $credencial['nombre'] }} por un canal seguro.</p>
        <dl class="credencial">
            <dt>Usuario</dt><dd><code>{{ $credencial['correo'] }}</code></dd>
            <dt>Contraseña temporal</dt><dd><code>{{ $credencial['clave'] }}</code></dd>
        </dl>
        <p class="ayuda">Se muestra una sola vez. Al ingresar deberá cambiarla y configurar su segundo factor.</p>
    </section>
@endif

@if ($errors->has('usuarios'))
    <p class="aviso aviso-error" role="alert">{{ $errors->first('usuarios') }}</p>
@endif

<div class="encabezado-acciones">
    <p class="ayuda">{{ $usuarios->count() }} usuarios · {{ $usuarios->where('activo', true)->count() }} activos</p>
    @can('users.manage')
        <a class="boton boton-auto" href="{{ route('usuarios.crear') }}">Nuevo usuario</a>
    @endcan
</div>

<section class="tarjeta tarjeta-tabla">
    <div class="tabla-envoltorio">
        <table class="tabla">
            <caption class="visualmente-oculto">Usuarios del sistema</caption>
            <thead>
                <tr>
                    <th scope="col">Usuario</th>
                    <th scope="col">Cargo</th>
                    <th scope="col">Perfil</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Último ingreso</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($usuarios as $u)
                <tr class="{{ $u->activo ? '' : 'fila-inactiva' }}">
                    <td>
                        <strong>{{ $u->nombre }}</strong> @if ($u->is($yo)) <span class="ayuda">(usted)</span> @endif
                        <br><span class="ayuda">{{ $u->email }}</span>
                    </td>
                    <td>{{ $u->cargo ?: '—' }}</td>
                    <td><span class="insignia {{ $u->perfil === 'Personalizado' ? 'insignia-violeta' : 'insignia-azul' }}">{{ $u->perfil }}</span>
                        <br><span class="ayuda">{{ count($u->permisos ?? []) }} de {{ count(\App\Support\Permisos::todos()) }} permisos</span></td>
                    <td>
                        <span class="insignia {{ $u->activo ? 'insignia-verde' : 'insignia-gris' }}">{{ $u->activo ? 'Activo' : 'Desactivado' }}</span>
                        <br><span class="ayuda">2FA: {{ $u->tiene2faConfirmado() ? 'sí' : 'pendiente' }}</span>
                    </td>
                    <td>{{ $u->ultimo_ingreso_at?->format('d-m-Y H:i') ?? 'Nunca' }}</td>
                    <td>
                        <ul class="acciones">
                            @can('users.manage')
                                <li><a href="{{ route('usuarios.editar', $u) }}">Editar datos</a></li>
                            @endcan
                            @can('permissions.manage')
                                <li><a href="{{ route('usuarios.permisos', $u) }}">Permisos</a></li>
                            @endcan
                            @can('users.manage')
                                <li><a href="{{ route('usuarios.confirmar', [$u, 'reiniciar-clave']) }}">Reiniciar contraseña</a></li>
                                <li><a href="{{ route('usuarios.confirmar', [$u, 'reiniciar-2fa']) }}">Reiniciar 2FA</a></li>
                                @if (! $u->is($yo))
                                    <li><a href="{{ route('usuarios.confirmar', [$u, $u->activo ? 'desactivar' : 'activar']) }}">{{ $u->activo ? 'Desactivar' : 'Reactivar' }}</a></li>
                                @endif
                            @endcan
                            @can('users.delete')
                                @if (! $u->is($yo) && $u->ultimo_ingreso_at === null)
                                    <li><a class="enlace-peligro" href="{{ route('usuarios.confirmar', [$u, 'eliminar']) }}">Eliminar</a></li>
                                @endif
                            @endcan
                        </ul>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

<details class="tarjeta detalle-resumen">
    <summary>Resumen de permisos de todos los usuarios</summary>
    <div class="tabla-envoltorio">
        <table class="tabla tabla-resumen">
            <thead>
                <tr>
                    <th scope="col">Permiso</th>
                    @foreach ($usuarios as $u)
                        <th scope="col" class="centro">{{ $u->nombres }}<br><span class="ayuda">{{ $u->apellido1 }}</span></th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($catalogo as $grupo => $permisos)
                    <tr class="fila-grupo"><th scope="colgroup" colspan="{{ $usuarios->count() + 1 }}">{{ $grupo }}</th></tr>
                    @foreach ($permisos as $clave => $nombre)
                        <tr>
                            <th scope="row">{{ $nombre }}</th>
                            @foreach ($usuarios as $u)
                                <td class="centro">
                                    @if ($u->tienePermiso($clave))
                                        <span class="si" aria-hidden="true">✓</span><span class="visualmente-oculto">sí</span>
                                    @else
                                        <span class="no" aria-hidden="true">—</span><span class="visualmente-oculto">no</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
</details>
@endsection
