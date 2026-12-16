<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Usuarios;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class Reiniciar2fa extends Command
{
    protected $signature = 'ark:reiniciar-2fa {email}';

    protected $description = 'Borra el segundo factor de un usuario (teléfono perdido); deberá configurarlo de nuevo al ingresar';

    public function handle(Usuarios $usuarios): int
    {
        $usuario = User::where('email', Str::lower($this->argument('email')))->first();
        if (! $usuario) {
            $this->error('No existe un usuario con ese correo.');

            return self::FAILURE;
        }

        $usuarios->reiniciar2fa($usuario);

        $this->info("Segundo factor reiniciado para {$usuario->nombre}. Verifique su identidad por otro medio antes de entregarle acceso.");

        return self::SUCCESS;
    }
}
