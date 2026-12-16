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

    public const PERFILES = [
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
            default => null,
        };
    }

    public static function esValido(string $permiso): bool
    {
        return array_key_exists($permiso, self::CATALOGO);
    }
}
