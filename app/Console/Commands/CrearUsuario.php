<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Auditoria;
use App\Support\Permisos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CrearUsuario extends Command
{
    protected $signature = 'ark:crear-usuario
        {email : Correo (será el usuario de ingreso)}
        {nombres : Nombres}
        {apellido1 : Primer apellido}
        {--apellido2= : Segundo apellido}
        {--cargo= : Cargo}
        {--perfil=Inspector / Informante : Directora, Encargada de Convivencia, Inspector General, Inspector / Informante o Personalizado}
        {--permisos= : Solo para el perfil Personalizado: lista separada por comas}';

    protected $description = 'Crea un usuario con una contraseña temporal que debe cambiar en el primer ingreso';

    public function handle(): int
    {
        $perfil = (string) $this->option('perfil');
        if (! in_array($perfil, Permisos::PERFILES, true)) {
            $this->error('Perfil inválido. Opciones: '.implode(', ', Permisos::PERFILES));

            return self::FAILURE;
        }

        $permisos = Permisos::plantilla($perfil);
        if ($permisos === null) {
            $permisos = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('permisos')))));
            $invalidos = array_diff($permisos, Permisos::todos());
            if ($invalidos) {
                $this->error('Permisos inválidos: '.implode(', ', $invalidos));

                return self::FAILURE;
            }
        }

        $correo = Str::lower(trim((string) $this->argument('email')));
        $validador = Validator::make(
            ['email' => $correo, 'nombres' => $this->argument('nombres'), 'apellido1' => $this->argument('apellido1')],
            ['email' => ['required', 'email', 'max:190', 'unique:users,email'], 'nombres' => ['required', 'max:120'], 'apellido1' => ['required', 'max:80']],
        );
        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $temporal = Str::password(20, true, true, false, false);

        $usuario = User::create([
            'nombres' => $this->argument('nombres'),
            'apellido1' => $this->argument('apellido1'),
            'apellido2' => $this->option('apellido2') ?: null,
            'email' => $correo,
            'password' => $temporal,
            'cargo' => $this->option('cargo') ?: null,
            'perfil' => $perfil,
            'permisos' => $permisos,
            'activo' => true,
            'debe_cambiar_clave' => true,
        ]);

        Auditoria::registrar('usuario.creado', $usuario->id, ['origen' => 'consola']);

        $this->info("Usuario creado: {$usuario->nombre} <{$usuario->email}> · {$perfil}");
        $this->line('Contraseña temporal (se muestra una sola vez, entréguela por un canal seguro):');
        $this->line($temporal);
        $this->line('Deberá cambiarla y configurar el segundo factor en su primer ingreso.');

        return self::SUCCESS;
    }
}
