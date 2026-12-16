<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** "Recordarme" no existe: una sesión persistente saltaría el cierre por inactividad. */
class QuitarRecordarme
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->request->remove('remember');
        $request->query->remove('remember');

        return $next($request);
    }
}
