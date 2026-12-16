<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Auditoria;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Reiniciar2fa extends Command
{
    protected $signature = 'ark:reiniciar-2fa {email}';

    protected $description = 'Borra el segundo factor de un usuario (teléfono perdido); deberá configurarlo de nuevo al ingresar';

    public function handle(): int
    {
        $usuario = User::where('email', Str::lower($this->argument('email')))->first();
        if (! $usuario) {
            $this->error('No existe un usuario con ese correo.');

            return self::FAILURE;
        }

        $usuario->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        DB::table('sessions')->where('user_id', $usuario->id)->delete();
        Auditoria::registrar('2fa.reiniciado_admin', $usuario->id, ['origen' => 'consola']);

        $this->info("Segundo factor reiniciado para {$usuario->nombre}. Debe verificar su identidad por otro medio antes de entregarle acceso.");

        return self::SUCCESS;
    }
}
