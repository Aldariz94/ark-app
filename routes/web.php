<?php

use App\Http\Controllers\CuentaController;
use App\Http\Controllers\PanelController;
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
});
