<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Auditoria;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RestablecerClave extends Command
{
    protected $signature = 'ark:restablecer-clave {email}';

    protected $description = 'Genera una contraseña temporal, cierra todas sus sesiones y exige cambiarla al ingresar';

    public function handle(): int
    {
        $usuario = User::where('email', Str::lower($this->argument('email')))->first();
        if (! $usuario) {
            $this->error('No existe un usuario con ese correo.');

            return self::FAILURE;
        }

        $temporal = Str::password(20, true, true, false, false);
        $usuario->forceFill(['password' => $temporal, 'debe_cambiar_clave' => true, 'clave_cambiada_at' => null])->save();
        DB::table('sessions')->where('user_id', $usuario->id)->delete();
        Auditoria::registrar('clave.reiniciada_admin', $usuario->id, ['origen' => 'consola']);

        $this->info("Contraseña reiniciada para {$usuario->nombre}. Sus sesiones abiertas fueron cerradas.");
        $this->line('Contraseña temporal (se muestra una sola vez):');
        $this->line($temporal);

        return self::SUCCESS;
    }
}
