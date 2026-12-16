<?php

use App\Http\Controllers\CuentaController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\UsuariosController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(Auth::check() ? 'panel' : 'login'));

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/panel', [PanelController::class, 'index'])->name('panel');

    Route::get('/cuenta/clave', [CuentaController::class, 'clave'])->name('cuenta.clave');
    Route::post('/cuenta/clave', [CuentaController::class, 'guardarClave'])
        ->middleware('throttle:6,1')
        ->name('cuenta.clave.guardar');

    // Ver o configurar el segundo factor exige haber confirmado la contraseña hace poco.
    Route::get('/cuenta/seguridad', [CuentaController::class, 'seguridad'])
        ->middleware('password.confirm')
        ->name('cuenta.seguridad');

    // Usuarios. Ver la lista: users.view. Las pantallas y acciones que cambian cuentas piden además haber
    // confirmado la contraseña hace poco, y se validan siempre en el servidor.
    Route::prefix('usuarios')->name('usuarios.')->group(function () {
        Route::get('/', [UsuariosController::class, 'index'])->middleware('can:users.view')->name('index');

        Route::middleware(['can:users.manage', 'password.confirm'])->group(function () {
            Route::get('/crear', [UsuariosController::class, 'crear'])->name('crear');
            Route::post('/', [UsuariosController::class, 'guardar'])->name('guardar');
            Route::get('/{usuario}/editar', [UsuariosController::class, 'editar'])->name('editar');
            Route::put('/{usuario}', [UsuariosController::class, 'actualizar'])->name('actualizar');
        });

        Route::middleware(['can:permissions.manage', 'password.confirm'])->group(function () {
            Route::get('/{usuario}/permisos', [UsuariosController::class, 'permisos'])->name('permisos');
            Route::put('/{usuario}/permisos', [UsuariosController::class, 'guardarPermisos'])->name('permisos.guardar');
        });

        // El permiso de cada acción (users.manage o users.delete) se valida dentro del controlador.
        Route::middleware(['password.confirm'])->group(function () {
            Route::get('/{usuario}/accion/{accion}', [UsuariosController::class, 'confirmar'])->name('confirmar');
            Route::post('/{usuario}/accion/{accion}', [UsuariosController::class, 'ejecutar'])->middleware('throttle:20,1')->name('ejecutar');
        });
    });
});
