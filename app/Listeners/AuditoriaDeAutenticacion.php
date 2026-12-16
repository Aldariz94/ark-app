<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\Auditoria;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;

/** Deja constancia de los eventos de acceso. Nunca guarda correos ni contraseñas. */
class AuditoriaDeAutenticacion
{
    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Login::class, function (Login $e) {
            if ($e->user instanceof User) {
                $e->user->forceFill(['ultimo_ingreso_at' => now()])->saveQuietly();
                request()->session()->put('ark.inicio', now()->timestamp);
            }
            Auditoria::registrar('login.ok', $e->user->getAuthIdentifier());
        });

        $events->listen(Failed::class, fn (Failed $e) => Auditoria::registrar(
            'login.fallido',
            $e->user?->getAuthIdentifier(),
            ['huella' => Auditoria::huella($e->credentials['email'] ?? null)],
        ));

        $events->listen(Logout::class, fn (Logout $e) => Auditoria::registrar('logout', $e->user?->getAuthIdentifier()));

        foreach ([
            TwoFactorAuthenticationChallenged::class => '2fa.desafio',
            TwoFactorAuthenticationFailed::class => '2fa.fallido',
            ValidTwoFactorAuthenticationCodeProvided::class => '2fa.ok',
            TwoFactorAuthenticationEnabled::class => '2fa.iniciado',
            TwoFactorAuthenticationConfirmed::class => '2fa.confirmado',
            RecoveryCodeReplaced::class => '2fa.codigo_recuperacion_usado',
            RecoveryCodesGenerated::class => '2fa.codigos_regenerados',
        ] as $evento => $accion) {
            $events->listen($evento, fn ($e) => Auditoria::registrar($accion, $e->user?->getAuthIdentifier()));
        }
    }
}
