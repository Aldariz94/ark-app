<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\EntornoDeDesarrollo;
use App\Support\Permisos;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\RecoveryCode;

class DevSembrar extends Command
{
    protected $signature = 'ark:dev-sembrar {--clave=admin : Contraseña del administrador de desarrollo}';

    protected $description = 'SOLO DESARROLLO LOCAL: crea un super administrador y usuarios de ejemplo (datos ficticios)';

    public function handle(TwoFactorAuthenticationProvider $proveedor): int
    {
        if (! EntornoDeDesarrollo::esLocal()) {
            $this->error('Este comando solo funciona en un equipo local (APP_ENV=local y APP_URL=http://localhost…).');
            $this->line('En un sitio publicado cree las cuentas con ark:crear-usuario: clave temporal y segundo factor.');

            return self::FAILURE;
        }

        $secreto = $proveedor->generateSecretKey();
        $admin = User::updateOrCreate(['email' => 'admin@colegio.example'], [
            'nombres' => 'Administrador',
            'apellido1' => 'Desarrollo',
            'apellido2' => null,
            'password' => (string) $this->option('clave'),
            'cargo' => 'Super administrador (desarrollo)',
            'perfil' => 'Personalizado',
            'permisos' => Permisos::todos(),
            'activo' => true,
            'debe_cambiar_clave' => false,
        ]);
        // Estos campos no son asignables en masa (a propósito): se fijan de forma explícita.
        $admin->forceFill([
            'clave_cambiada_at' => now(),
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt($secreto),
            'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode([RecoveryCode::generate(), RecoveryCode::generate()])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        // Usuarios ficticios para poblar la lista. Clave aleatoria que nadie conoce: no pueden ingresar.
        $ejemplos = [
            ['directora@colegio.example', 'Ana María', 'Valdés', 'Rivas', 'Directora', 'Directora'],
            ['convivencia@colegio.example', 'Carolina', 'Pizarro', 'Soto', 'Encargada de Convivencia', 'Encargada de Convivencia Escolar'],
            ['inspectoria@colegio.example', 'Rodrigo', 'Saavedra', 'Lillo', 'Inspector General', 'Inspector General'],
            ['inspector@colegio.example', 'Jorge', 'Muñoz', 'Vera', 'Inspector / Informante', 'Inspector de patio'],
        ];
        foreach ($ejemplos as [$correo, $nombres, $a1, $a2, $perfil, $cargo]) {
            User::firstOrCreate(['email' => $correo], [
                'nombres' => $nombres, 'apellido1' => $a1, 'apellido2' => $a2, 'cargo' => $cargo,
                'perfil' => $perfil, 'permisos' => Permisos::plantilla($perfil),
                'password' => Str::random(40), 'activo' => true, 'debe_cambiar_clave' => true,
            ]);
        }

        $this->info('Listo. Ingreso de desarrollo:');
        $this->line('  Correo:     admin@colegio.example');
        $this->line('  Contraseña: '.$this->option('clave'));
        $this->line('  Segundo factor: agregue esta clave a su app autenticadora, o use `php artisan ark:dev-codigo` para ver el código:');
        $this->line('  '.$secreto);

        return self::SUCCESS;
    }
}
