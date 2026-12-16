<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\EntornoDeDesarrollo;
use Illuminate\Console\Command;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

class DevCodigo extends Command
{
    protected $signature = 'ark:dev-codigo {email=admin@colegio.example}';

    protected $description = 'SOLO DESARROLLO LOCAL: muestra el código del segundo factor vigente de un usuario';

    public function handle(): int
    {
        if (! EntornoDeDesarrollo::esLocal()) {
            $this->error('Este comando solo funciona en un equipo local.');

            return self::FAILURE;
        }

        $usuario = User::where('email', $this->argument('email'))->first();
        if (! $usuario || empty($usuario->two_factor_secret)) {
            $this->error('El usuario no existe o no tiene segundo factor.');

            return self::FAILURE;
        }

        $secreto = Fortify::currentEncrypter()->decrypt($usuario->two_factor_secret);
        $this->line((new Google2FA)->getCurrentOtp($secreto));

        return self::SUCCESS;
    }
}
