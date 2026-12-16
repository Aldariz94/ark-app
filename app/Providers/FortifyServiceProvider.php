<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::twoFactorChallengeView(fn () => view('auth.desafio-2fa'));
        Fortify::confirmPasswordView(fn () => view('auth.confirmar-clave'));

        // Mismo mensaje y mismo tiempo de respuesta exista o no el correo, y las cuentas inactivas no ingresan.
        Fortify::authenticateUsing(function (Request $request) {
            $usuario = User::where('email', Str::lower((string) $request->input('email')))->first();
            $clave = (string) $request->input('password');

            if ($usuario === null) {
                Hash::make($clave); // igualar el costo de la verificación

                return null;
            }

            return Hash::check($clave, $usuario->password) && $usuario->activo ? $usuario : null;
        });

        RateLimiter::for('login', function (Request $request) {
            $correo = Str::lower((string) $request->input('email'));

            return [
                // 5 por minuto por correo+IP, 20 por minuto por IP y 20 por hora por correo (fuerza bruta lenta).
                Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request)),
                Limit::perMinute(20)->by('login-ip:'.$request->ip()),
                Limit::perHour(20)->by('login-correo:'.sha1($correo)),
            ];
        });

        RateLimiter::for('two-factor', function (Request $request) {
            $id = (string) $request->session()->get('login.id');

            return [
                Limit::perMinute(5)->by('2fa:'.$id),
                Limit::perHour(20)->by('2fa-hora:'.$id),
            ];
        });
    }
}
