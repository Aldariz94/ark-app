<?php

namespace App\Services;

use App\Exceptions\ReglaDeUsuarios;
use App\Models\User;
use App\Support\Auditoria;
use App\Support\Permisos;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Administración de cuentas. Lo usan la consola y la interfaz web: las reglas de seguridad son las mismas.
 *
 * Auditoría: `user_id` es quien ejecuta la acción (null si es por consola) y `meta.objetivo` la cuenta afectada.
 */
class Usuarios
{
    private const NOMBRE = '/^[\pL\pM][\pL\pM\' .\-]*$/u';

    /** @return array<string, mixed> */
    public function reglas(?User $existente = null): array
    {
        return [
            'nombres' => ['required', 'string', 'max:120', 'regex:'.self::NOMBRE],
            'apellido1' => ['required', 'string', 'max:80', 'regex:'.self::NOMBRE],
            'apellido2' => ['nullable', 'string', 'max:80', 'regex:'.self::NOMBRE],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($existente?->id)],
            'cargo' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @param  array<string, mixed>  $datos  nombres, apellido1, apellido2?, email, cargo?
     * @return array{0: User, 1: string} usuario y contraseña temporal (se entrega una sola vez)
     */
    public function crear(array $datos, string $perfil, array $permisos, ?User $actor = null): array
    {
        $datos['email'] = Str::lower(trim((string) ($datos['email'] ?? '')));
        $datos = Validator::make($datos, $this->reglas())->validate();
        [$perfil, $permisos] = $this->normalizarPerfil($perfil, $permisos);

        $temporal = $this->claveTemporal();
        $usuario = User::create($datos + [
            'password' => $temporal,
            'perfil' => $perfil,
            'permisos' => $permisos,
            'activo' => true,
            'debe_cambiar_clave' => true,
        ]);

        $this->auditar('usuario.creado', $usuario, $actor, ['perfil' => $perfil]);

        return [$usuario, $temporal];
    }

    /** @param  array<string, mixed>  $datos */
    public function actualizarDatos(User $usuario, array $datos, ?User $actor = null): void
    {
        $datos['email'] = Str::lower(trim((string) ($datos['email'] ?? '')));
        $datos = Validator::make($datos, $this->reglas($usuario))->validate();

        $cambioCorreo = $datos['email'] !== $usuario->email;
        $usuario->fill($datos)->save();

        // Cambiar el correo cambia la identidad de ingreso: se cierran las sesiones abiertas.
        if ($cambioCorreo) {
            $this->cerrarSesiones($usuario);
        }
        $this->auditar('usuario.editado', $usuario, $actor, ['cambio_correo' => $cambioCorreo]);
    }

    /** @param  list<string>  $permisos */
    public function asignarPermisos(User $usuario, string $perfil, array $permisos, ?User $actor = null): void
    {
        [$perfil, $permisos] = $this->normalizarPerfil($perfil, $permisos);

        if ($actor && $actor->is($usuario)) {
            foreach (['users.manage', 'permissions.manage'] as $critico) {
                if ($usuario->tienePermiso($critico) && ! in_array($critico, $permisos, true)) {
                    throw new ReglaDeUsuarios('No puede quitarse a sí mismo los permisos de administración de usuarios.');
                }
            }
        }
        $this->exigirAdministrador($usuario, activo: $usuario->activo, permisos: $permisos);

        $usuario->forceFill(['perfil' => $perfil, 'permisos' => $permisos])->save();
        // Los permisos se leen en cada petición, pero se cierran las sesiones para que nada quede en caché.
        $this->cerrarSesiones($usuario, excepto: $actor && $actor->is($usuario) ? session()->getId() : null);
        $this->auditar('usuario.permisos', $usuario, $actor, ['perfil' => $perfil, 'cantidad' => count($permisos)]);
    }

    public function cambiarEstado(User $usuario, bool $activo, ?User $actor = null): void
    {
        if (! $activo) {
            if ($actor && $actor->is($usuario)) {
                throw new ReglaDeUsuarios('No puede desactivar su propia cuenta.');
            }
            $this->exigirAdministrador($usuario, activo: false, permisos: $usuario->permisos ?? []);
        }

        $usuario->forceFill(['activo' => $activo])->save();
        if (! $activo) {
            $this->cerrarSesiones($usuario);
        }
        $this->auditar($activo ? 'usuario.activado' : 'usuario.desactivado', $usuario, $actor);
    }

    /** @return string contraseña temporal (se entrega una sola vez) */
    public function reiniciarClave(User $usuario, ?User $actor = null): string
    {
        $temporal = $this->claveTemporal();
        $usuario->forceFill(['password' => $temporal, 'debe_cambiar_clave' => true, 'clave_cambiada_at' => null])->save();
        $this->cerrarSesiones($usuario);
        $this->auditar('usuario.clave_reiniciada', $usuario, $actor);

        return $temporal;
    }

    public function reiniciar2fa(User $usuario, ?User $actor = null): void
    {
        $usuario->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        $this->cerrarSesiones($usuario);
        $this->auditar('usuario.2fa_reiniciado', $usuario, $actor);
    }

    /** Solo se pueden eliminar cuentas creadas por error: si alguien ya ingresó, se desactiva (queda su historial). */
    public function eliminar(User $usuario, ?User $actor = null): void
    {
        if ($actor && $actor->is($usuario)) {
            throw new ReglaDeUsuarios('No puede eliminar su propia cuenta.');
        }
        if ($usuario->ultimo_ingreso_at !== null) {
            throw new ReglaDeUsuarios('Esta cuenta ya ingresó al sistema: no se elimina, se desactiva para conservar su historial.');
        }
        $this->exigirAdministrador($usuario, activo: false, permisos: []);

        $this->cerrarSesiones($usuario);
        $id = $usuario->id;
        $usuario->delete();
        Auditoria::registrar('usuario.eliminado', $actor?->id, ['objetivo' => $id, 'origen' => $actor ? 'web' : 'consola']);
    }

    public function claveTemporal(): string
    {
        return Str::password(20, true, true, false, false);
    }

    /** @param  list<string>  $permisos */
    private function normalizarPerfil(string $perfil, array $permisos): array
    {
        if (! in_array($perfil, Permisos::PERFILES, true)) {
            throw new ReglaDeUsuarios('El perfil indicado no existe.');
        }

        $plantilla = Permisos::plantilla($perfil);
        if ($plantilla !== null) {
            return [$perfil, $plantilla];
        }

        $permisos = array_values(array_unique($permisos));
        $invalidos = array_diff($permisos, Permisos::todos());
        if ($invalidos) {
            throw new ReglaDeUsuarios('Permisos inválidos: '.implode(', ', $invalidos));
        }

        return [$perfil, $permisos];
    }

    /** Debe quedar al menos una cuenta activa que pueda administrar usuarios y permisos. */
    private function exigirAdministrador(User $cambiado, bool $activo, array $permisos): void
    {
        $esAdmin = fn (bool $a, array $p) => $a && in_array('users.manage', $p, true) && in_array('permissions.manage', $p, true);

        $antes = User::where('activo', true)->get()->filter(fn (User $u) => $esAdmin(true, $u->permisos ?? []));
        $despues = $antes->reject(fn (User $u) => $u->is($cambiado))->count() + ($esAdmin($activo, $permisos) ? 1 : 0);

        if ($antes->isNotEmpty() && $despues === 0) {
            throw new ReglaDeUsuarios('Debe quedar al menos una cuenta activa que administre usuarios y permisos.');
        }
    }

    private function cerrarSesiones(User $usuario, ?string $excepto = null): void
    {
        DB::table('sessions')->where('user_id', $usuario->id)->when($excepto, fn ($q) => $q->where('id', '!=', $excepto))->delete();
    }

    /** @param  array<string, scalar|null>  $meta */
    private function auditar(string $accion, User $objetivo, ?User $actor, array $meta = []): void
    {
        Auditoria::registrar($accion, $actor?->id, ['objetivo' => $objetivo->id, 'origen' => $actor ? 'web' : 'consola'] + $meta);
    }
}
