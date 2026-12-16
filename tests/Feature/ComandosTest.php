<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ComandosTest extends TestCase
{
    use RefreshDatabase;

    public function test_crear_usuario_genera_clave_temporal_y_exige_cambiarla(): void
    {
        $this->artisan('ark:crear-usuario', [
            'email' => 'Directora@Colegio.Example', 'nombres' => 'Ana María', 'apellido1' => 'Valdés',
            '--apellido2' => 'Rivas', '--perfil' => 'Directora', '--cargo' => 'Directora',
        ])->assertSuccessful()->expectsOutputToContain('Contraseña temporal');

        $u = User::where('email', 'directora@colegio.example')->firstOrFail();
        $this->assertTrue($u->debe_cambiar_clave);
        $this->assertCount(14, $u->permisos);
        $log = AuditLog::where('accion', 'usuario.creado')->firstOrFail();
        $this->assertNull($log->user_id); // por consola no hay un usuario que actúe
        $this->assertSame($u->id, $log->meta['objetivo']);
        $this->assertSame('consola', $log->meta['origen']);
    }

    public function test_crear_usuario_valida_perfil_correo_y_permisos(): void
    {
        $this->artisan('ark:crear-usuario', ['email' => 'a@colegio.example', 'nombres' => 'A', 'apellido1' => 'B', '--perfil' => 'Rey'])->assertFailed();
        $this->artisan('ark:crear-usuario', ['email' => 'no-es-correo', 'nombres' => 'A', 'apellido1' => 'B'])->assertFailed();
        $this->artisan('ark:crear-usuario', ['email' => 'a@colegio.example', 'nombres' => 'A', 'apellido1' => 'B', '--perfil' => 'Personalizado', '--permisos' => 'casos.create,hackear'])->assertFailed();
        $this->assertSame(0, User::count());

        $this->artisan('ark:crear-usuario', ['email' => 'a@colegio.example', 'nombres' => 'A', 'apellido1' => 'B', '--perfil' => 'Personalizado', '--permisos' => 'casos.create'])->assertSuccessful();
        $this->assertSame(['casos.create'], User::first()->permisos);
        $this->artisan('ark:crear-usuario', ['email' => 'a@colegio.example', 'nombres' => 'A', 'apellido1' => 'B'])->assertFailed();
    }

    public function test_restablecer_clave_cierra_sesiones_y_exige_cambio(): void
    {
        $u = User::factory()->con2fa()->create();
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $u->id, 'payload' => 'x', 'last_activity' => time()]);
        $antes = $u->password;

        $this->artisan('ark:restablecer-clave', ['email' => $u->email])->assertSuccessful();

        $u->refresh();
        $this->assertNotSame($antes, $u->password);
        $this->assertTrue($u->debe_cambiar_clave);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $u->id)->count());
    }

    public function test_reiniciar_2fa_borra_el_secreto(): void
    {
        $u = User::factory()->con2fa()->create();

        $this->artisan('ark:reiniciar-2fa', ['email' => $u->email])->assertSuccessful();

        $this->assertFalse($u->fresh()->tiene2faConfirmado());
        $this->assertNull($u->fresh()->two_factor_secret);
    }

    public function test_desactivar_y_activar(): void
    {
        User::factory()->create(); // otro administrador: siempre debe quedar uno activo
        $u = User::factory()->create();

        $this->artisan('ark:usuario', ['accion' => 'desactivar', 'email' => $u->email])->assertSuccessful();
        $this->assertFalse($u->fresh()->activo);
        $this->artisan('ark:usuario', ['accion' => 'activar', 'email' => $u->email])->assertSuccessful();
        $this->assertTrue($u->fresh()->activo);
        $this->artisan('ark:usuario', ['accion' => 'borrar', 'email' => $u->email])->assertFailed();
    }

    public function test_purgar_auditoria_elimina_solo_lo_antiguo(): void
    {
        DB::table('audit_logs')->insert([
            ['accion' => 'vieja', 'created_at' => now()->subDays(config('ark.auditoria_dias') + 5)],
            ['accion' => 'reciente', 'created_at' => now()->subDays(2)],
        ]);

        $this->artisan('ark:auditoria-purgar')->assertSuccessful();

        $this->assertDatabaseMissing('audit_logs', ['accion' => 'vieja']);
        $this->assertDatabaseHas('audit_logs', ['accion' => 'reciente']);
    }
}
