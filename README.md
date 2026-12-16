# A.R.K. — Accompaniment, Record & Knowledge System

Sistema de acompañamiento y convivencia escolar (Prekínder a 4° Medio). Este repositorio es el **proyecto real**;
el demo navegable vive en otro repositorio (`ark-demo`).

> **Estado: parte 1 — acceso seguro.** Login, verificación en dos pasos, sesiones, permisos y auditoría de accesos.
> Casos, estudiantes y usuarios se incorporan en las siguientes partes.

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
php artisan test          # 41 pruebas: ingreso, 2FA, sesiones, permisos, auditoría y comandos
vendor/bin/pint --test    # estilo
composer audit            # vulnerabilidades en dependencias
```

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

Perfiles: `Directora`, `Encargada de Convivencia`, `Inspector General`, `Inspector / Informante`, `Personalizado`
(con `--permisos=casos.create,casos.view_own`).

## Documentación

- [`docs/SEGURIDAD.md`](docs/SEGURIDAD.md): controles implementados, decisiones y lista de verificación para publicar.
