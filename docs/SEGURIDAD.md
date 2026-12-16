# Seguridad — partes 1 y 2: acceso y usuarios

Este sistema guardará datos de menores de edad. Los controles siguen OWASP ASVS (nivel 2) para autenticación y
sesiones. Ningún sistema es "a prueba de hackeos": el objetivo es reducir la superficie, detectar y poder recuperarse.

## Controles implementados

| Área | Control | Dónde |
|---|---|---|
| Cuentas | Sin auto-registro y **sin recuperación por correo** (menos superficie de ataque). Las crea y reinicia el administrador. | `routes/web.php`, `config/fortify.php`, comandos `ark:*` |
| Contraseñas | Hash bcrypt (o argon2id si el hosting lo soporta), mínimo 12 y máximo 72 caracteres, no puede contener el correo, rechazo de claves filtradas (opcional, k-anonimato). Clave temporal aleatoria de 20 caracteres que debe cambiarse en el primer ingreso. | `AppServiceProvider`, `CuentaController` |
| Segundo factor | **Obligatorio** (TOTP) y no se puede desactivar, regenerar ni consultar una vez confirmado; solo el administrador lo reinicia. Códigos de recuperación de un solo uso. | `EstadoDeCuenta` |
| Fuerza bruta | Por correo+IP (5/min), por IP (20/min) y por correo (20/hora); el desafío 2FA también (5/min, 20/hora). Respuesta 429. | `FortifyServiceProvider` |
| Enumeración de usuarios | Mismo mensaje y costo de verificación exista o no el correo; las cuentas inactivas reciben el mismo mensaje. | `FortifyServiceProvider` |
| Sesiones | Cookie `HttpOnly`, `Secure`, `SameSite=Strict`, cifrada; 30 min de inactividad y 8 h como máximo; se regenera al ingresar; se cierran las demás sesiones al cambiar la clave; **sin "recordarme"**. | `config/session.php`, `EstadoDeCuenta`, `QuitarRecordarme` |
| Contraseña reciente | Ver o configurar el segundo factor exige confirmar la contraseña (vigencia 15 min). | `routes/web.php`, `config/auth.php` |
| Cabeceras | CSP estricta sin scripts ni estilos en línea, HSTS por HTTPS, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, `no-store` (nada queda en cachés), `noindex`. | `EncabezadosDeSeguridad` |
| Permisos | Los 15 permisos del demo como "puertas"; **todo lo no concedido está prohibido**; una cuenta desactivada no tiene ninguno. | `Permisos`, `AppServiceProvider` |
| Auditoría | Ingresos, fallos, bloqueos, 2FA, cambios de clave y administración. **No guarda correos, contraseñas ni nombres** (solo identificadores y una huella irreversible del correo). Solo se agrega; la aplicación no puede modificarla ni borrarla. Retención configurable. | `Auditoria`, `AuditLog`. En acciones de administración `user_id` es quien actúa (vacío si es por consola) y `meta.objetivo` la cuenta afectada. |
| Errores | Páginas de error sin detalles; `APP_DEBUG=false` en producción. | `resources/views/errors` |
| Administración de usuarios | Cada permiso se valida en el servidor (no solo se oculta el botón). Pantallas y acciones que cambian cuentas exigen contraseña confirmada hace poco. No se puede desactivar, eliminar ni degradar a uno mismo; siempre queda un administrador activo; cuenta nueva con el perfil más bajo salvo que se pueda cambiar permisos; cambios de correo, permisos, clave o 2FA cierran las sesiones de esa cuenta; solo se eliminan cuentas nunca usadas. Clave temporal aleatoria mostrada una sola vez, nunca registrada. Nombres validados y siempre escapados al mostrarse. | `Usuarios` (servicio), `UsuariosController` |
| Herramientas de desarrollo | `ark:dev-sembrar` y `ark:dev-codigo` solo funcionan con `APP_ENV=local` **y** una dirección `http://localhost`, `127.0.0.1`, `*.test` o `*.localhost`. Fuera de eso se niegan, aunque se deje `APP_ENV=local` por error. | `EntornoDeDesarrollo` |
| Dependencias | Versiones fijadas (`composer.lock`), `composer audit` en cada cambio, Dependabot semanal. | `.github` |

## Lo que no está en esta parte (pendiente)

- Cifrado de campos sensibles en la base de datos y eliminación de datos (partes siguientes).
- Respaldos propios cifrados y registro de eliminaciones fuera de la base.
- Revisión externa de seguridad (prueba de intrusión) **antes de cargar datos reales**.
- Alertas por actividad sospechosa (hoy solo hay registro).

## Lista de verificación para publicar (hosting compartido)

Los fallos más comunes en Laravel sobre hosting compartido son de **configuración**, no de código.

1. **La carpeta pública es `public/`.** El dominio o subdominio debe apuntar a `public/`. El resto del proyecto (incluido `.env`) queda **fuera** de la carpeta pública. Comprobar que `https://sitio/.env` y `https://sitio/composer.json` responden 403/404.
2. `.env` con permisos `600`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`.
3. HTTPS forzado desde el panel del hosting; comprobar la cabecera `Strict-Transport-Security`.
4. Usuario de base de datos **exclusivo** de esta aplicación, con permisos solo sobre su base. Sin acceso remoto a la base.
5. phpMyAdmin con clave fuerte y sin compartir. Lo que se cambia ahí **no queda auditado**: no usarlo para editar datos.
6. SSH **solo con llave**; sin contraseña.
7. `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`.
8. Tarea programada cada minuto: `php artisan schedule:run`.
9. Crear el primer usuario con `ark:crear-usuario`, entregar la clave temporal por un canal seguro y verificar el flujo completo (cambio de clave y 2FA).
10. Revisar los registros (`storage/logs`) tras el primer día. Nunca dejar `APP_DEBUG=true`.

### Subdominio de pruebas

- Carpeta, base de datos y usuario de base de datos **propios**, distintos de producción; otro `APP_KEY`.
- `APP_ENV=staging`, `APP_DEBUG=false`.
- Protegerlo además con **autenticación básica del servidor** (capa extra antes del login) y no enlazarlo desde ningún sitio.
- **Solo datos ficticios.** Nunca la nómina real.

## Si se sospecha un problema

1. `php artisan ark:usuario desactivar correo` para la cuenta afectada (cierra sus sesiones).
2. Revisar `audit_logs` (`login.fallido`, `bloqueo.limite`, `2fa.fallido`, `sesion.*`).
3. Cambiar `APP_KEY` cierra **todas** las sesiones y invalida los datos cifrados con esa clave (hacerlo solo si es necesario).
4. Cambiar las claves de base de datos y revisar el acceso SSH y al panel del hosting.
