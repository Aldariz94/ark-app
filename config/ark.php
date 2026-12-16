<?php

return [
    /*
    | Duración máxima de una sesión desde el ingreso, aunque haya actividad.
    | La inactividad se controla con SESSION_LIFETIME (minutos).
    */
    'sesion_absoluta_minutos' => (int) env('ARK_SESION_ABSOLUTA_MINUTOS', 480),

    /* Días que se conserva el registro de auditoría de accesos (no contiene datos personales). */
    'auditoria_dias' => (int) env('ARK_AUDITORIA_DIAS', 365),

    /* Rechaza contraseñas que aparecen en filtraciones conocidas (consulta de k-anonimato; requiere salida a internet). */
    'verificar_claves_filtradas' => (bool) env('ARK_VERIFICAR_CLAVES_FILTRADAS', false),

    'clave_minimo' => 12,
    'clave_maximo' => 72,
];
