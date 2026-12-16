# Publicar A.R.K. en el hosting (subdominio de pruebas)

Guía para un hosting compartido con SSH y Composer. **Use un subdominio solo para pruebas**, con su propia base de
datos y **datos ficticios**. Producción será otro subdominio, con otra base y otras claves.

Reemplace `SUBDOMINIO.SU-DOMINIO` por su dirección real y `u000000000` por su usuario del hosting. No escriba su dominio
real en este repositorio ni en commits.

> Lo que dice esta guía sobre el panel del hosting puede variar en nombres o menús. Donde hay incertidumbre se indica
> **Verificar**. El punto crítico es el paso 3 (carpeta pública).

## 0. Qué necesita antes de empezar

- Acceso al panel del hosting y a la consola (SSH).
- PHP 8.3 o superior disponible para el subdominio.
- Una clave SSH (si no tiene, genérela en su equipo: `ssh-keygen -t ed25519`).

## 1. Crear el subdominio y la base de datos (en el panel)

1. Crear el subdominio de pruebas (por ejemplo `pruebas`) **en la sección "Sitios web" como un sitio PHP**. No usar la
   sección "Web Apps": esa es para aplicaciones Node.js desplegadas desde GitHub y A.R.K. es PHP. Deje que el panel genere el
   certificado HTTPS.
2. Crear una base de datos MariaDB **solo para pruebas**, con su propio usuario y una contraseña larga. Anote nombre, usuario
   y contraseña (el panel suele anteponer un prefijo, copie los nombres completos).
3. Activar el acceso SSH y agregar su clave pública.

## 2. Versión de PHP

1. En el panel, fije **PHP 8.3 o superior** para el subdominio. Verifique que estén activas las extensiones `pdo_mysql`,
   `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `curl` y `sodium`.
2. Conéctese por SSH y confirme la versión de **la consola** (puede ser distinta de la del sitio):

```bash
ssh -p PUERTO u000000000@SERVIDOR
```

```bash
php -v
```

Si la consola muestra una versión menor a 8.3, busque el binario correcto y úselo con `PHP=/ruta/a/php` en los comandos
siguientes (**Verificar** con el soporte del hosting cuál es la ruta):

```bash
ls /opt/alt 2>/dev/null
```

## 3. La carpeta pública debe ser `public/` (lo más importante)

El proyecto completo (incluido `.env`, con las claves) debe quedar **fuera** de lo que el servidor publica. Solo la carpeta
`public/` debe ser pública. Hay dos formas; use la A si el panel la permite.

**A. Apuntar el subdominio a `public/`.** Al crear o editar el subdominio, elija una carpeta personalizada que termine en
`.../ark-pruebas/public` (el proyecto se instala en el paso 4, en `~/ark-pruebas`). **Verificar** que el panel lo permita.

**B. Enlace simbólico.** Si el subdominio usa una carpeta fija (por ejemplo `~/domains/SUBDOMINIO.SU-DOMINIO/public_html`),
reemplace esa carpeta por un enlace a `public/`:

```bash
rm -rf ~/domains/SUBDOMINIO.SU-DOMINIO/public_html
```

```bash
ln -s ~/ark-pruebas/public ~/domains/SUBDOMINIO.SU-DOMINIO/public_html
```

(La ruta exacta de la carpeta del subdominio depende del hosting. **Verificar** y no borrar nada que no sea de este subdominio.)

Más adelante el script de verificación comprueba que `.env` y el resto no se puedan descargar.

## 4. Instalar el proyecto

```bash
cd ~
```

```bash
git clone https://github.com/Aldariz94/ark-app.git ark-pruebas
```

```bash
cd ark-pruebas
```

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
```

Si Composer usa un PHP antiguo, use `PHP=/ruta/a/php /ruta/a/php $(which composer) install …`.

## 5. Configuración (`.env`)

```bash
cp .env.example .env
```

```bash
php artisan key:generate --force
```

Edite `.env` (por ejemplo con `nano .env`) y complete:

| Variable | Valor |
|---|---|
| `APP_URL` | `https://SUBDOMINIO.SU-DOMINIO` |
| `APP_ENV` | `production` (se mantiene para probar con la misma configuración que producción) |
| `APP_DEBUG` | `false` (nunca `true`) |
| `DB_HOST` / `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | los de la base de pruebas |
| `DB_CONNECTION` | `mariadb` (si falla, pruebe `mysql`) |
| `HASH_DRIVER` | `bcrypt` (o `argon2id` si `php -r 'var_dump(defined("PASSWORD_ARGON2ID"));'` muestra `true`) |
| `ARK_VERIFICAR_CLAVES_FILTRADAS` | `true` (necesita salida a internet; si falla, `false`) |

No cambie `SESSION_*` salvo que sepa por qué: ya vienen configuradas de forma estricta (cookie segura, 30 minutos de inactividad).

```bash
chmod 600 .env
```

## 6. Base de datos y primer usuario

```bash
php artisan migrate --force
```

Cree el primer usuario con el perfil que administra cuentas (se muestra una **contraseña temporal una sola vez**):

```bash
php artisan ark:crear-usuario correo@colegio.example "Nombres" Apellido1 --perfil="Administrador del sistema" --cargo="Administrador"
```

No use `ark:dev-sembrar` aquí: se niega fuera de un equipo local, a propósito.

## 7. Cachés y permisos

```bash
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

```bash
chmod -R u+rwX storage bootstrap/cache
```

## 8. Tarea programada (cron)

En el panel, cree una tarea que se ejecute **cada minuto**:

```text
cd /home/u000000000/ark-pruebas && php artisan schedule:run >> /dev/null 2>&1
```

(Sirve para la limpieza diaria de la auditoría. Si la consola usa otro PHP, escriba la ruta completa del binario 8.3.)

## 9. Proteger el sitio de pruebas con una clave del servidor

El sitio de pruebas es público en internet. Antes de compartirlo, agregue una capa **antes** del login:
en el panel, "Proteger directorio con contraseña" sobre el subdominio (**Verificar** que exista). Use un usuario y clave
distintos de los de A.R.K. No lo enlace desde ningún sitio.

## 10. Verificar desde fuera

Desde su equipo (necesita `curl`), en una copia del repositorio:

```bash
scripts/verificar-sitio.sh https://SUBDOMINIO.SU-DOMINIO
```

Si el sitio tiene clave de servidor:

```bash
ARK_AUTH=usuario:clave scripts/verificar-sitio.sh https://SUBDOMINIO.SU-DOMINIO
```

Debe terminar con **0 con problemas**. Los fallos más típicos:

| Resultado | Causa probable |
|---|---|
| `/.env → 200` | La carpeta pública no es `public/` (paso 3). **Corregir antes de seguir.** |
| `falta Strict-Transport-Security` | `APP_URL` no empieza con `https://`, o el sitio se sirve por http. |
| `cookie sin Secure` | `SESSION_SECURE_COOKIE` no está en `true`. |
| `la página de error muestra detalles` | `APP_DEBUG=true`. |
| `/login → 500` | Revise `storage/logs/` (`tail -n 50 storage/logs/laravel-*.log`): suele ser la base de datos o la versión de PHP. |

Después, pruebe a mano: ingrese con el usuario creado, cambie la contraseña, configure el segundo factor y vuelva a ingresar.

## 11. Actualizar (cada vez que haya cambios)

En su equipo, los cambios llegan al repositorio. En el servidor:

```bash
cd ~/ark-pruebas && scripts/desplegar.sh
```

El script pone el sitio en mantenimiento, trae el código, instala dependencias, aplica migraciones, regenera cachés y vuelve a
abrir el sitio. Si algo falla, **el sitio queda en mantenimiento** (mejor que publicar a medias) y muestra el error.

Con otro PHP: `PHP=/ruta/a/php scripts/desplegar.sh`. Después de actualizar, repita la verificación del paso 10.

## 12. Si algo sale mal

- **Pantalla en blanco o error 500:** `tail -n 50 ~/ark-pruebas/storage/logs/laravel-*.log`. No active `APP_DEBUG` en un sitio publicado.
- **"No application encryption key":** falta `php artisan key:generate --force`, y luego `php artisan config:cache`.
- **Cambió `.env` y no hace efecto:** `php artisan config:cache` (la configuración queda en caché).
- **No puede ingresar:** `php artisan ark:restablecer-clave correo` y `php artisan ark:reiniciar-2fa correo`.
- **Sitio expuesto por error:** `php artisan down`, corrija la carpeta pública y recién entonces `php artisan up`.

## 13. Antes de usar datos reales

Esta guía publica un sitio **de pruebas con datos ficticios**. Antes de cargar datos reales: revisión externa de seguridad,
respaldos probados (con restauración), sitio de producción separado, y revisión de la lista de `docs/SEGURIDAD.md`.
