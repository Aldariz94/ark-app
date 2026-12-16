#!/usr/bin/env bash
# Revisa desde fuera que un sitio publicado esté bien configurado (no necesita entrar al servidor).
# Uso:   scripts/verificar-sitio.sh https://subdominio.ejemplo.cl
# Si el sitio tiene clave de servidor (autenticación básica):   ARK_AUTH=usuario:clave scripts/verificar-sitio.sh URL
set -uo pipefail

URL="${1:-}"
[ -n "$URL" ] || { echo "Uso: $0 https://subdominio.ejemplo.cl"; exit 2; }
URL="${URL%/}"
AUTH=()
[ -n "${ARK_AUTH:-}" ] && AUTH=(-u "$ARK_AUTH")

ok=0; mal=0
bien()  { echo "  ✔ $1"; ok=$((ok+1)); }
falla() { echo "  ✘ $1"; mal=$((mal+1)); }

estado() { curl -s -o /dev/null -w '%{http_code}' --max-time 20 "${AUTH[@]}" "$@"; }
cabeceras() { curl -s -D - -o /dev/null --max-time 20 "${AUTH[@]}" "$@" | tr -d '\r'; }

es_https=0; [[ "$URL" == https://* ]] && es_https=1

echo "Archivos que NUNCA deben poder descargarse (esperado: 403 o 404)"
for ruta in /.env /.env.example /.git/config /composer.json /composer.lock /artisan /phpunit.xml /README.md \
            /storage/logs/laravel.log /vendor/autoload.php /database/database.sqlite /app/Models/User.php /config/app.php; do
    c=$(estado "$URL$ruta")
    if [[ "$c" == "403" || "$c" == "404" ]]; then bien "$ruta → $c"; else falla "$ruta → $c (¡expuesto o mal configurado!)"; fi
done

echo; echo "Página de ingreso"
c=$(estado "$URL/login"); [[ "$c" == "200" ]] && bien "/login → 200" || falla "/login → $c"
h=$(cabeceras "$URL/login")
tiene() { echo "$h" | grep -qi "^$1:" ; }
for cab in content-security-policy x-frame-options x-content-type-options referrer-policy permissions-policy; do
    tiene "$cab" && bien "cabecera $cab" || falla "falta la cabecera $cab"
done
echo "$h" | grep -i '^cache-control:' | grep -qi 'no-store' && bien "cache-control: no-store" || falla "falta cache-control: no-store"
echo "$h" | grep -i '^content-security-policy:' | grep -qi 'unsafe-inline' && falla "la política de contenido permite 'unsafe-inline'" || bien "política de contenido sin 'unsafe-inline'"
tiene x-powered-by && falla "se revela x-powered-by (versión de PHP)" || bien "no se revela la versión de PHP"
cookies=$(echo "$h" | grep -i '^set-cookie:' || true)
if [ -n "$cookies" ]; then
    echo "$cookies" | grep -qi 'httponly' && bien "cookie de sesión HttpOnly" || falla "cookie de sesión sin HttpOnly"
    echo "$cookies" | grep -qi 'samesite=strict' && bien "cookie SameSite=Strict" || falla "cookie sin SameSite=Strict"
    if [ $es_https -eq 1 ]; then echo "$cookies" | grep -qi 'secure' && bien "cookie Secure" || falla "cookie sin Secure"; fi
else
    falla "no se recibió ninguna cookie de sesión"
fi

if [ $es_https -eq 1 ]; then
    echo; echo "HTTPS"
    tiene strict-transport-security && bien "HSTS activo" || falla "falta Strict-Transport-Security"
    curl -s -o /dev/null --max-time 20 "${AUTH[@]}" "$URL/login" && bien "certificado válido" || falla "el certificado no es válido"
    http_url="http://${URL#https://}"
    destino=$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' --max-time 20 "${AUTH[@]}" "$http_url/login")
    [[ "$destino" == 30*" https://"* ]] && bien "http redirige a https" || falla "http no redirige a https ($destino)"
fi

echo; echo "Rutas que no deben existir o deben protegerse"
for ruta in /register /forgot-password /reset-password/x; do
    c=$(estado "$URL$ruta"); [[ "$c" == "404" ]] && bien "$ruta → 404" || falla "$ruta → $c (debería ser 404)"
done
c=$(estado "$URL/panel"); [[ "$c" == "302" ]] && bien "/panel sin sesión → 302 al ingreso" || falla "/panel sin sesión → $c"
c=$(estado "$URL/usuarios"); [[ "$c" == "302" ]] && bien "/usuarios sin sesión → 302 al ingreso" || falla "/usuarios sin sesión → $c"

echo; echo "Errores sin detalles internos"
cuerpo=$(curl -s --max-time 20 "${AUTH[@]}" "$URL/ruta-que-no-existe-$$")
if echo "$cuerpo" | grep -qiE 'whoops|stack trace|vendor/laravel|APP_KEY|DB_PASSWORD'; then falla "la página de error muestra detalles internos (¿APP_DEBUG=true?)"; else bien "la página de error no muestra detalles"; fi

echo; echo "Resultado: $ok correctas, $mal con problemas"
[ $mal -eq 0 ]
