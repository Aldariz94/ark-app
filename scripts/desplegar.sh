#!/usr/bin/env bash
# Publica o actualiza A.R.K. en el servidor: modo mantenimiento, código, dependencias, migraciones y cachés.
# Uso:   scripts/desplegar.sh [rama]        (por defecto: main)
# Si el PHP de la línea de comandos no es 8.3+, indique el binario:   PHP=/ruta/a/php scripts/desplegar.sh
set -euo pipefail

cd "$(dirname "$0")/.."
PHP="${PHP:-php}"
COMPOSER="${COMPOSER:-composer}"
RAMA="${1:-main}"

fallo() { echo "ERROR: $*" >&2; exit 1; }

"$PHP" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' || fallo "se necesita PHP 8.3 o superior (PHP=$PHP). Vea docs/DESPLIEGUE.md, paso 2."
[ -f .env ] || fallo "falta el archivo .env (copie .env.example y complételo)."
grep -q '^APP_DEBUG=false' .env || fallo "APP_DEBUG debe ser false en el servidor."
grep -q '^APP_KEY=base64:' .env || fallo "falta APP_KEY (ejecute: $PHP artisan key:generate)."
grep -q '^APP_ENV=local' .env && fallo "APP_ENV no debe ser local en el servidor."

echo "→ Modo mantenimiento"
"$PHP" artisan down --retry=30 >/dev/null 2>&1 || true

# Si algo falla a partir de aquí el sitio queda en mantenimiento (mejor que publicar código a medias).
trap 'echo; echo "FALLÓ el despliegue: el sitio sigue en modo mantenimiento. Revise el error de arriba." >&2' ERR

echo "→ Código ($RAMA)"
git fetch --quiet origin "$RAMA"
git checkout --quiet "$RAMA"
git merge --ff-only "origin/$RAMA"

echo "→ Dependencias (sin herramientas de desarrollo)"
"$COMPOSER" install --no-dev --prefer-dist --optimize-autoloader --no-interaction

echo "→ Base de datos (migraciones)"
"$PHP" artisan migrate --force

echo "→ Cachés"
"$PHP" artisan config:cache
"$PHP" artisan route:cache
"$PHP" artisan view:cache

echo "→ Permisos de archivos"
chmod 600 .env
chmod -R u+rwX storage bootstrap/cache

echo "→ Vulnerabilidades conocidas en dependencias"
"$COMPOSER" audit --no-interaction || echo "   (revise el aviso de arriba)"

trap - ERR
"$PHP" artisan up
echo "✔ Listo. Verifique el sitio con: scripts/verificar-sitio.sh https://SU-SUBDOMINIO"
