<?php

namespace App\Console\Commands;

use App\Exceptions\ReglaDeUsuarios;
use App\Services\Usuarios;
use App\Support\Permisos;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class CrearUsuario extends Command
{
    protected $signature = 'ark:crear-usuario
        {email : Correo (será el usuario de ingreso)}
        {nombres : Nombres}
        {apellido1 : Primer apellido}
        {--apellido2= : Segundo apellido}
        {--cargo= : Cargo}
        {--perfil=Inspector / Informante : Administrador del sistema, Directora, Encargada de Convivencia, Inspector General, Inspector / Informante o Personalizado}
        {--permisos= : Solo para el perfil Personalizado: lista separada por comas}';

    protected $description = 'Crea un usuario con una contraseña temporal que debe cambiar en el primer ingreso';

    public function handle(Usuarios $usuarios): int
    {
        $permisos = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('permisos')))));

        try {
            [$usuario, $temporal] = $usuarios->crear([
                'email' => $this->argument('email'),
                'nombres' => $this->argument('nombres'),
                'apellido1' => $this->argument('apellido1'),
                'apellido2' => $this->option('apellido2') ?: null,
                'cargo' => $this->option('cargo') ?: null,
            ], (string) $this->option('perfil'), $permisos);
        } catch (ValidationException $e) {
            foreach ($e->validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        } catch (ReglaDeUsuarios $e) {
            $this->error($e->getMessage().' Perfiles: '.implode(', ', Permisos::PERFILES));

            return self::FAILURE;
        }

        $this->info("Usuario creado: {$usuario->nombre} <{$usuario->email}> · {$usuario->perfil}");
        $this->line('Contraseña temporal (se muestra una sola vez, entréguela por un canal seguro):');
        $this->line($temporal);
        $this->line('Deberá cambiarla y configurar el segundo factor en su primer ingreso.');

        return self::SUCCESS;
    }
}
