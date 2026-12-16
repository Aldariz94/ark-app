<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Support\Str;

final class Auditoria
{
    /**
     * Registra una acción. NUNCA incluir nombres, correos ni RUT en $meta.
     *
     * @param  array<string, scalar|null>  $meta
     */
    public static function registrar(string $accion, ?int $userId = null, array $meta = []): void
    {
        $request = request();

        AuditLog::create([
            'user_id' => $userId,
            'accion' => $accion,
            'ip' => $request?->ip(),
            'agente' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
            'meta' => $meta ?: null,
        ]);
    }

    /** Huella irreversible de un correo, para correlacionar intentos sin guardar el correo. */
    public static function huella(?string $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        return substr(hash_hmac('sha256', Str::lower(trim($valor)), (string) config('app.key')), 0, 16);
    }
}
