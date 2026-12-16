<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Registro de auditoría: solo se agrega, nunca se modifica. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'audit_logs';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['meta' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('El registro de auditoría no se puede modificar.'));
        static::deleting(fn () => throw new LogicException('El registro de auditoría no se puede borrar desde la aplicación.'));
    }
}
