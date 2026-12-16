<?php

namespace App\Http\Middleware;

use App\Support\Auditoria;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Se aplica a toda petición con sesión iniciada:
 *  - cuenta desactivada → se cierra la sesión;
 *  - duración máxima de sesión (además del cierre por inactividad);
 *  - cambio de clave obligatorio en el primer ingreso o tras un reinicio;
 *  - segundo factor obligatorio: sin él, solo se puede configurarlo;
 *  - el segundo factor, una vez confirmado, no se puede desactivar, regenerar ni consultar desde la aplicación.
 */
class EstadoDeCuenta
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (! $usuario) {
            return $next($request);
        }

        if (! $usuario->activo) {
            return $this->cerrar($request, 'Su cuenta está desactivada.', 'sesion.cuenta_inactiva');
        }

        $inicio = $request->session()->get('ark.inicio');
        if ($inicio === null) {
            $request->session()->put('ark.inicio', now()->timestamp);
        } elseif (now()->timestamp - (int) $inicio >= config('ark.sesion_absoluta_minutos') * 60) {
            return $this->cerrar($request, 'Su sesión alcanzó la duración máxima. Ingrese nuevamente.', 'sesion.expirada_absoluta');
        }

        // El segundo factor no se desactiva ni se reemplaza desde aquí (solo el administrador lo reinicia).
        if ($request->is('user/two-factor-*') && ($request->isMethod('DELETE') || $usuario->tiene2faConfirmado())) {
            Auditoria::registrar('2fa.cambio_bloqueado', $usuario->id);
            abort(403);
        }

        if ($request->routeIs('logout')) {
            return $next($request);
        }

        if ($usuario->debe_cambiar_clave && ! $request->routeIs('cuenta.clave', 'cuenta.clave.guardar')) {
            return redirect()->route('cuenta.clave');
        }

        if (! $usuario->debe_cambiar_clave
            && ! $usuario->tiene2faConfirmado()
            && ! $request->routeIs('cuenta.seguridad', 'password.confirm', 'password.confirm.store', 'password.confirmation')
            && ! $request->is('user/*')) {
            return redirect()->route('cuenta.seguridad');
        }

        return $next($request);
    }

    private function cerrar(Request $request, string $mensaje, string $accion): Response
    {
        Auditoria::registrar($accion, $request->user()?->id);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('estado', $mensaje);
    }
}
