<?php

namespace App\Console\Commands;

use App\Exceptions\ReglaDeUsuarios;
use App\Models\User;
use App\Services\Usuarios;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CambiarEstadoUsuario extends Command
{
    protected $signature = 'ark:usuario {accion : desactivar o activar} {email}';

    protected $description = 'Desactiva (cierra sus sesiones) o reactiva el acceso de un usuario';

    public function handle(Usuarios $usuarios): int
    {
        $accion = (string) $this->argument('accion');
        if (! in_array($accion, ['desactivar', 'activar'], true)) {
            $this->error('La acción debe ser "desactivar" o "activar".');

            return self::FAILURE;
        }

        $usuario = User::where('email', Str::lower($this->argument('email')))->first();
        if (! $usuario) {
            $this->error('No existe un usuario con ese correo.');

            return self::FAILURE;
        }

        try {
            $usuarios->cambiarEstado($usuario, $accion === 'activar');
        } catch (ReglaDeUsuarios $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Usuario {$usuario->nombre}: acceso ".($accion === 'activar' ? 'reactivado.' : 'desactivado y sesiones cerradas.'));

        return self::SUCCESS;
    }
}
