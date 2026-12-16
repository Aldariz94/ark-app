<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ListarUsuarios extends Command
{
    protected $signature = 'ark:usuarios';

    protected $description = 'Lista los usuarios con su perfil, estado y segundo factor';

    public function handle(): int
    {
        $this->table(
            ['ID', 'Nombre', 'Correo', 'Perfil', 'Activo', '2FA', 'Último ingreso'],
            User::orderBy('id')->get()->map(fn (User $u) => [
                $u->id, $u->nombre, $u->email, $u->perfil,
                $u->activo ? 'sí' : 'no',
                $u->tiene2faConfirmado() ? 'sí' : 'no',
                $u->ultimo_ingreso_at?->format('d-m-Y H:i') ?? '—',
            ])->all(),
        );

        return self::SUCCESS;
    }
}
