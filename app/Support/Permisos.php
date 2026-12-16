<?php

namespace App\Support;

/**
 * Catálogo de permisos y perfiles base (los mismos 15 permisos del demo).
 * Todo lo que no esté permitido explícitamente está prohibido.
 */
final class Permisos
{
    public const CATALOGO = [
        'dashboard.view' => 'Ver Dashboard ejecutivo',
        'casos.create' => 'Crear casos',
        'casos.view_own' => 'Ver casos propios',
        'casos.view_all' => 'Ver todos los casos',
        'casos.manage' => 'Gestionar casos',
        'interviews.manage' => 'Registrar entrevistas',
        'convivencia.dictamen' => 'Emitir dictamen de convivencia',
        'directiva.intervene' => 'Nota de Dirección',
        'students.view' => 'Ver Hoja de Vida',
        'students.manage' => 'Registrar estudiantes y familias',
        'students.promote' => 'Promover / cambiar curso',
        'users.view' => 'Ver usuarios',
        'users.manage' => 'Gestionar usuarios',
        'users.delete' => 'Eliminar usuarios',
        'permissions.manage' => 'Cambiar permisos',
    ];

    public const GRUPOS = [
        'dashboard.view' => 'General',
        'casos.create' => 'Casos', 'casos.view_own' => 'Casos', 'casos.view_all' => 'Casos', 'casos.manage' => 'Casos',
        'interviews.manage' => 'Seguimiento', 'convivencia.dictamen' => 'Seguimiento', 'directiva.intervene' => 'Seguimiento',
        'students.view' => 'Estudiantes', 'students.manage' => 'Estudiantes', 'students.promote' => 'Estudiantes',
        'users.view' => 'Administración', 'users.manage' => 'Administración', 'users.delete' => 'Administración', 'permissions.manage' => 'Administración',
    ];

    public const DESCRIPCIONES = [
        'dashboard.view' => 'Acceso a indicadores y estadísticas globales.',
        'casos.create' => 'Reportar nuevos casos de convivencia.',
        'casos.view_own' => 'Solo los casos que la persona reportó.',
        'casos.view_all' => 'Acceso completo a la bandeja del colegio.',
        'casos.manage' => 'Cambiar el estado y la prioridad de los casos.',
        'interviews.manage' => 'Agregar entrevistas a la bitácora del caso.',
        'convivencia.dictamen' => 'Registrar conclusiones y medidas del caso.',
        'directiva.intervene' => 'Visto bueno, observación o revisión conjunta sobre dictámenes.',
        'students.view' => 'Consultar la Hoja de Vida de los estudiantes.',
        'students.manage' => 'Ingresar alumnos y adultos vinculados.',
        'students.promote' => 'Promover, repetir o egresar estudiantes.',
        'users.view' => 'Ver la lista de usuarios y sus permisos.',
        'users.manage' => 'Crear usuarios, editar sus datos y reiniciar accesos.',
        'users.delete' => 'Eliminar cuentas creadas por error (nunca usadas).',
        'permissions.manage' => 'Cambiar el perfil y los permisos de los usuarios.',
    ];

    public const PERFILES = [
        'Administrador del sistema',
        'Directora',
        'Encargada de Convivencia',
        'Inspector General',
        'Inspector / Informante',
        'Personalizado',
    ];

    /** @return list<string> */
    public static function todos(): array
    {
        return array_keys(self::CATALOGO);
    }

    /** @return list<string>|null null para "Personalizado" */
    public static function plantilla(string $perfil): ?array
    {
        return match ($perfil) {
            // El dictamen es de Convivencia: la Dirección deja notas o pide revisión conjunta.
            'Directora' => array_values(array_diff(self::todos(), ['convivencia.dictamen'])),
            'Encargada de Convivencia' => [
                'dashboard.view', 'casos.create', 'casos.view_own', 'casos.view_all', 'casos.manage',
                'interviews.manage', 'convivencia.dictamen', 'students.view', 'students.promote',
                'students.manage', 'users.view',
            ],
            'Inspector General' => [
                'dashboard.view', 'casos.create', 'casos.view_own', 'casos.view_all', 'casos.manage',
                'interviews.manage', 'convivencia.dictamen', 'students.view', 'students.manage',
            ],
            'Inspector / Informante' => ['casos.create', 'casos.view_own'],
            // Administra cuentas y accesos, pero no ve casos ni estudiantes (mínimo privilegio).
            'Administrador del sistema' => ['users.view', 'users.manage', 'users.delete', 'permissions.manage'],
            default => null,
        };
    }

    /** @return array<string, array<string, string>> grupo => [permiso => nombre] */
    public static function agrupados(): array
    {
        $grupos = [];
        foreach (self::CATALOGO as $clave => $nombre) {
            $grupos[self::GRUPOS[$clave]][$clave] = $nombre;
        }

        return $grupos;
    }

    public static function esValido(string $permiso): bool
    {
        return array_key_exists($permiso, self::CATALOGO);
    }
}
