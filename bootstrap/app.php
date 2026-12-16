<?php

use App\Http\Middleware\EncabezadosDeSeguridad;
use App\Http\Middleware\EstadoDeCuenta;
use App\Http\Middleware\QuitarRecordarme;
use App\Support\Auditoria;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Cabeceras de seguridad en TODAS las respuestas (también errores y archivos).
        $middleware->append(EncabezadosDeSeguridad::class);

        $middleware->web(append: [
            QuitarRecordarme::class,
            EstadoDeCuenta::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Sesión o formulario vencido: volver al ingreso con un mensaje claro.
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            return redirect()->route('login')->with('estado', 'La página expiró. Ingrese nuevamente.');
        });

        // Se deja constancia de los bloqueos por exceso de intentos (sin alterar la respuesta normal).
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            Auditoria::registrar('bloqueo.limite', null, ['ruta' => $request->path()]);

            return null;
        });
    })->create();
