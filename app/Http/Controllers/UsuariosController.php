<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaDeUsuarios;
use App\Models\User;
use App\Services\Usuarios;
use App\Support\Permisos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UsuariosController
{
    /** Acciones que piden confirmación: permiso requerido y texto. */
    private const ACCIONES = [
        'desactivar' => ['permiso' => 'users.manage', 'titulo' => 'Desactivar acceso', 'boton' => 'Desactivar', 'peligro' => true,
            'texto' => 'No podrá ingresar y sus sesiones abiertas se cerrarán. Su historial se conserva y se puede reactivar.'],
        'activar' => ['permiso' => 'users.manage', 'titulo' => 'Reactivar acceso', 'boton' => 'Reactivar', 'peligro' => false,
            'texto' => 'Podrá volver a ingresar con su contraseña y su segundo factor.'],
        'reiniciar-clave' => ['permiso' => 'users.manage', 'titulo' => 'Reiniciar contraseña', 'boton' => 'Generar contraseña temporal', 'peligro' => true,
            'texto' => 'Se genera una contraseña temporal, se cierran sus sesiones y deberá cambiarla al ingresar. La verá una sola vez.'],
        'reiniciar-2fa' => ['permiso' => 'users.manage', 'titulo' => 'Reiniciar segundo factor', 'boton' => 'Reiniciar segundo factor', 'peligro' => true,
            'texto' => 'Se borra su verificación en dos pasos (por ejemplo, teléfono perdido) y deberá configurarla de nuevo. Verifique su identidad por otro medio antes de continuar.'],
        'eliminar' => ['permiso' => 'users.delete', 'titulo' => 'Eliminar cuenta', 'boton' => 'Eliminar definitivamente', 'peligro' => true,
            'texto' => 'Solo se pueden eliminar cuentas creadas por error y que nunca ingresaron. Esta acción no se puede deshacer.'],
    ];

    public function __construct(private Usuarios $usuarios) {}

    public function index(Request $request)
    {
        return view('usuarios.index', [
            'usuarios' => User::orderBy('apellido1')->orderBy('nombres')->get(),
            'yo' => $request->user(),
            'catalogo' => Permisos::agrupados(),
            'credencial' => session('credencial'),
        ]);
    }

    public function crear()
    {
        return view('usuarios.formulario', ['usuario' => null, 'perfiles' => Permisos::PERFILES]);
    }

    public function guardar(Request $request): RedirectResponse
    {
        [$perfil, $permisos] = $this->perfilSolicitado($request, null);

        try {
            [$usuario, $temporal] = $this->usuarios->crear(
                $request->only(['nombres', 'apellido1', 'apellido2', 'email', 'cargo']),
                $perfil,
                $permisos,
                $request->user(),
            );
        } catch (ReglaDeUsuarios $e) {
            return back()->withInput()->withErrors(['perfil' => $e->getMessage()]);
        }

        return redirect()->route('usuarios.index')->with('credencial', [
            'nombre' => $usuario->nombre,
            'correo' => $usuario->email,
            'clave' => $temporal,
            'motivo' => 'Cuenta creada.',
        ]);
    }

    public function editar(User $usuario)
    {
        return view('usuarios.formulario', ['usuario' => $usuario, 'perfiles' => Permisos::PERFILES]);
    }

    public function actualizar(Request $request, User $usuario): RedirectResponse
    {
        $this->usuarios->actualizarDatos($usuario, $request->only(['nombres', 'apellido1', 'apellido2', 'email', 'cargo']), $request->user());

        return redirect()->route('usuarios.index')->with('estado', 'Datos actualizados.');
    }

    public function permisos(User $usuario)
    {
        return view('usuarios.permisos', ['usuario' => $usuario, 'perfiles' => Permisos::PERFILES]);
    }

    public function guardarPermisos(Request $request, User $usuario): RedirectResponse
    {
        [$perfil, $permisos] = $this->perfilSolicitado($request, $usuario);

        try {
            $this->usuarios->asignarPermisos($usuario, $perfil, $permisos, $request->user());
        } catch (ReglaDeUsuarios $e) {
            return back()->withInput()->withErrors(['perfil' => $e->getMessage()]);
        }

        return redirect()->route('usuarios.index')->with('estado', 'Permisos actualizados.');
    }

    public function confirmar(User $usuario, string $accion)
    {
        $def = $this->accion($accion);

        return view('usuarios.confirmar', ['usuario' => $usuario, 'accion' => $accion, 'def' => $def]);
    }

    public function ejecutar(Request $request, User $usuario, string $accion): RedirectResponse
    {
        $this->accion($accion);
        $actor = $request->user();

        try {
            switch ($accion) {
                case 'desactivar':
                    $this->usuarios->cambiarEstado($usuario, false, $actor);

                    return redirect()->route('usuarios.index')->with('estado', "Acceso de {$usuario->nombre} desactivado.");
                case 'activar':
                    $this->usuarios->cambiarEstado($usuario, true, $actor);

                    return redirect()->route('usuarios.index')->with('estado', "Acceso de {$usuario->nombre} reactivado.");
                case 'reiniciar-clave':
                    $temporal = $this->usuarios->reiniciarClave($usuario, $actor);

                    return redirect()->route('usuarios.index')->with('credencial', [
                        'nombre' => $usuario->nombre, 'correo' => $usuario->email, 'clave' => $temporal, 'motivo' => 'Contraseña reiniciada.',
                    ]);
                case 'reiniciar-2fa':
                    $this->usuarios->reiniciar2fa($usuario, $actor);

                    return redirect()->route('usuarios.index')->with('estado', "Segundo factor de {$usuario->nombre} reiniciado.");
                default:
                    $nombre = $usuario->nombre;
                    $this->usuarios->eliminar($usuario, $actor);

                    return redirect()->route('usuarios.index')->with('estado', "Cuenta de {$nombre} eliminada.");
            }
        } catch (ReglaDeUsuarios $e) {
            return redirect()->route('usuarios.index')->withErrors(['usuarios' => $e->getMessage()]);
        }
    }

    /** @return array<string, mixed> */
    private function accion(string $accion): array
    {
        abort_unless(isset(self::ACCIONES[$accion]), 404);
        abort_unless(Gate::allows(self::ACCIONES[$accion]['permiso']), 403);

        return self::ACCIONES[$accion];
    }

    /**
     * Perfil y permisos pedidos. Sin "Cambiar permisos" no se puede elegir: las cuentas nuevas parten con el perfil más bajo.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function perfilSolicitado(Request $request, ?User $existente): array
    {
        if (! Gate::allows('permissions.manage')) {
            return [$existente?->perfil ?? 'Inspector / Informante', $existente?->permisos ?? Permisos::plantilla('Inspector / Informante')];
        }

        return [(string) $request->input('perfil', $existente?->perfil ?? 'Inspector / Informante'), array_map('strval', (array) $request->input('permisos', []))];
    }
}
