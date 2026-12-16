<?php

namespace Database\Factories;

use App\Models\User;
use App\Support\Permisos;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nombres' => fake()->firstName(),
            'apellido1' => fake()->lastName(),
            'apellido2' => fake()->lastName(),
            'email' => fake()->unique()->userName().'@colegio.example',
            'password' => static::$password ??= Hash::make('Clave-de-prueba-12345'),
            'cargo' => 'Cargo de prueba',
            'perfil' => 'Directora',
            'permisos' => Permisos::plantilla('Directora'),
            'activo' => true,
            'debe_cambiar_clave' => false,
            'clave_cambiada_at' => now(),
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }

    public function debeCambiarClave(): static
    {
        return $this->state(fn () => ['debe_cambiar_clave' => true, 'clave_cambiada_at' => null]);
    }

    /** Con segundo factor ya configurado y confirmado. */
    public function con2fa(): static
    {
        return $this->state(function () {
            $secreto = 'JBSWY3DPEHPK3PXP';

            return [
                'two_factor_secret' => encrypt($secreto),
                'two_factor_recovery_codes' => encrypt(json_encode(['aaaaaaaaaa-bbbbbbbbbb', 'cccccccccc-dddddddddd'])),
                'two_factor_confirmed_at' => now(),
            ];
        });
    }
}
