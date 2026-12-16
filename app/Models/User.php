<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['nombres', 'apellido1', 'apellido2', 'email', 'password', 'cargo', 'perfil', 'permisos', 'activo', 'debe_cambiar_clave'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, TwoFactorAuthenticatable;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'permisos' => 'array',
            'activo' => 'boolean',
            'debe_cambiar_clave' => 'boolean',
            'clave_cambiada_at' => 'datetime',
            'ultimo_ingreso_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function getNombreAttribute(): string
    {
        return trim(implode(' ', array_filter([$this->nombres, $this->apellido1, $this->apellido2])));
    }

    public function tienePermiso(string $permiso): bool
    {
        return $this->activo && in_array($permiso, $this->permisos ?? [], true);
    }

    public function tiene2faConfirmado(): bool
    {
        return $this->two_factor_confirmed_at !== null && ! empty($this->two_factor_secret);
    }
}
