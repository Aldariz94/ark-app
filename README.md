# A.R.K. — Accompaniment, Record & Knowledge System

Sistema de acompañamiento y convivencia escolar (Prekínder a 4° Medio). Este repositorio es el **proyecto real**;
el demo navegable vive en otro repositorio (`ark-demo`).

> **Estado: partes 1 y 2.** Acceso seguro (login, verificación en dos pasos, sesiones, permisos, auditoría) y
> **administración de usuarios y permisos**. Casos y estudiantes se incorporan en las siguientes partes.

## Reglas del repositorio

- **Nunca** se suben datos reales (alumnos, apoderados, funcionarios), claves, archivos `.env` ni respaldos.
- Los datos de prueba son siempre ficticios (dominio `colegio.example`).
- No se menciona al establecimiento ni su dominio en el código, la documentación ni los commits.

## Requisitos

- PHP **8.3 o superior** (extensiones habituales de Laravel; `sodium` y `pdo_mysql`).
- MariaDB 10.6+ (producción). SQLite para desarrollo y pruebas.
- Composer 2.

## Desarrollo local

```bash
composer install
cp .env.example .env          # luego ajustar: APP_ENV=local, APP_DEBUG=true, DB_CONNECTION=sqlite, SESSION_SECURE_COOKIE=false
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve
```

## Pruebas

```bash
php artisan test          # 68 pruebas: ingreso, 2FA, sesiones, permisos, auditoría, usuarios y comandos
vendor/bin/pint --test    # estilo
composer audit            # vulnerabilidades en dependencias
```

## Desarrollo: super administrador local

Solo en un equipo local (`APP_ENV=local` y `APP_URL=http://localhost…`; si no, los comandos se niegan):

```bash
php artisan ark:dev-sembrar      # crea admin@colegio.example / contraseña "admin" (15 permisos, 2FA ya configurado) y 4 usuarios de ejemplo
php artisan ark:dev-codigo       # muestra el código de 6 dígitos vigente del administrador (no hace falta el teléfono)
```

> **No usar nunca una clave como "admin" en un sitio accesible desde internet**, ni siquiera de pruebas: en horas hay
> robots probando `admin/admin`. En el subdominio de pruebas las cuentas se crean con `ark:crear-usuario` (clave
> temporal larga y segundo factor).

## Usuarios y permisos (pantalla `/usuarios`)

Ver la lista pide `users.view`. Crear, editar, reiniciar clave o 2FA y desactivar piden `users.manage`; cambiar el perfil o
los permisos pide `permissions.manage`; eliminar (solo cuentas nunca usadas) pide `users.delete`. Todo lo que cambia una
cuenta exige haber confirmado la contraseña hace menos de 15 minutos y queda en la auditoría.

Reglas: nadie puede desactivarse, eliminarse ni quitarse a sí mismo la administración; siempre debe quedar al menos una cuenta
activa que administre usuarios y permisos; las cuentas nuevas parten con el perfil más bajo salvo que quien las crea pueda
cambiar permisos; la clave temporal se muestra una sola vez.

## Administración (por consola)

No hay registro de usuarios ni recuperación de clave por correo: **las cuentas las administra una persona**.

| Comando | Qué hace |
|---|---|
| `php artisan ark:crear-usuario correo "Nombres" Apellido1 --apellido2= --perfil= --cargo=` | Crea un usuario con clave temporal (se muestra una sola vez). |
| `php artisan ark:restablecer-clave correo` | Nueva clave temporal y cierra todas sus sesiones. |
| `php artisan ark:reiniciar-2fa correo` | Borra su segundo factor (teléfono perdido). Verificar su identidad antes. |
| `php artisan ark:usuario desactivar\|activar correo` | Quita o devuelve el acceso (cierra sus sesiones). |
| `php artisan ark:usuarios` | Lista usuarios, perfil, estado y 2FA. |
| `php artisan ark:auditoria-purgar` | Elimina auditoría más antigua que la retención (se programa a diario). |

Perfiles: `Administrador del sistema` (solo administra cuentas), `Directora`, `Encargada de Convivencia`, `Inspector General`, `Inspector / Informante`, `Personalizado`
(con `--permisos=casos.create,casos.view_own`).

## Documentación

- [`docs/SEGURIDAD.md`](docs/SEGURIDAD.md): controles implementados, decisiones y lista de verificación para publicar.
- [`docs/DESPLIEGUE.md`](docs/DESPLIEGUE.md): publicar en el hosting paso a paso (subdominio de pruebas), con `scripts/desplegar.sh` y `scripts/verificar-sitio.sh`.
