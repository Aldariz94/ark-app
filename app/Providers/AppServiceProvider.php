<?php

namespace App\Providers;

use App\Listeners\AuditoriaDeAutenticacion;
use App\Models\User;
use App\Support\Permisos;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceHttps();
        }

        // Cada permiso es una "puerta". Lo que no está definido o no está concedido, está prohibido.
        foreach (Permisos::todos() as $permiso) {
            Gate::define($permiso, fn (User $usuario) => $usuario->tienePermiso($permiso));
        }

        Event::subscribe(AuditoriaDeAutenticacion::class);

        Password::defaults(function () {
            $regla = Password::min((int) config('ark.clave_minimo'))->max((int) config('ark.clave_maximo'));

            return config('ark.verificar_claves_filtradas') ? $regla->uncompromised() : $regla;
        });
    }
}
