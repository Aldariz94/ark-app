<?php

namespace App\Support;

/**
 * Las herramientas de desarrollo (cuenta con clave débil, códigos 2FA en pantalla) solo existen en un equipo local.
 * Nunca deben funcionar en un sitio accesible desde internet, aunque alguien deje APP_ENV=local por error.
 */
final class EntornoDeDesarrollo
{
    public static function esLocal(): bool
    {
        if (! app()->environment('local')) {
            return false;
        }

        $url = (string) config('app.url');
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return str_starts_with($url, 'http://')
            && ($host === 'localhost' || $host === '127.0.0.1' || $host === '[::1]' || str_ends_with($host, '.test') || str_ends_with($host, '.localhost'));
    }
}
