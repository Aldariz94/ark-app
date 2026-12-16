<?php

namespace App\Http\Controllers;

use App\Support\Auditoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class CuentaController
{
    public function clave(Request $request)
    {
        return view('cuenta.clave', ['obligatorio' => $request->user()->debe_cambiar_clave]);
    }

    public function guardarClave(Request $request)
    {
        $usuario = $request->user();

        $datos = $request->validate([
            'clave_actual' => ['required', 'string', 'current_password:web'],
            'clave_nueva' => ['required', 'string', 'confirmed', 'different:clave_actual', Password::defaults()],
        ], attributes: ['clave_actual' => 'contraseña actual', 'clave_nueva' => 'contraseña nueva']);

        if (str_contains(strtolower($datos['clave_nueva']), strtolower(strstr($usuario->email, '@', true) ?: $usuario->email))) {
            throw ValidationException::withMessages(['clave_nueva' => 'La contraseña no puede contener su correo.']);
        }

        $usuario->forceFill([
            'password' => $datos['clave_nueva'],
            'debe_cambiar_clave' => false,
            'clave_cambiada_at' => now(),
        ])->save();

        // Cierra todas las demás sesiones de esta cuenta y renueva la actual.
        Auth::logoutOtherDevices($datos['clave_nueva']);
        $request->session()->regenerate();
        Auditoria::registrar('clave.cambiada', $usuario->id);

        return redirect()->route('panel')->with('estado', 'Contraseña actualizada.');
    }

    public function seguridad(Request $request)
    {
        $usuario = $request->user();
        $iniciado = ! empty($usuario->two_factor_secret);

        return view('cuenta.seguridad', [
            'usuario' => $usuario,
            'confirmado' => $usuario->tiene2faConfirmado(),
            'iniciado' => $iniciado,
            // Solo mientras se configura: el código QR y la clave de respaldo manual.
            'qr' => $iniciado && ! $usuario->tiene2faConfirmado() ? $usuario->twoFactorQrCodeSvg() : null,
            'secreto' => $iniciado && ! $usuario->tiene2faConfirmado() ? decrypt($usuario->two_factor_secret) : null,
            'codigos' => $iniciado && ! $usuario->tiene2faConfirmado() ? $usuario->recoveryCodes() : [],
        ]);
    }
}
