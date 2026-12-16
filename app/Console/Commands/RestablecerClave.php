<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Usuarios;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class RestablecerClave extends Command
{
    protected $signature = 'ark:restablecer-clave {email}';

    protected $description = 'Genera una contraseña temporal, cierra todas sus sesiones y exige cambiarla al ingresar';

    public function handle(Usuarios $usuarios): int
    {
        $usuario = User::where('email', Str::lower($this->argument('email')))->first();
        if (! $usuario) {
            $this->error('No existe un usuario con ese correo.');

            return self::FAILURE;
        }

        $temporal = $usuarios->reiniciarClave($usuario);

        $this->info("Contraseña reiniciada para {$usuario->nombre}. Sus sesiones abiertas fueron cerradas.");
        $this->line('Contraseña temporal (se muestra una sola vez):');
        $this->line($temporal);

        return self::SUCCESS;
    }
}
