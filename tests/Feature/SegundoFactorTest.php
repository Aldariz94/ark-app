<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class SegundoFactorTest extends TestCase
{
    use RefreshDatabase;

    private const CLAVE = 'Clave-de-prueba-12345';

    private function codigoValido(string $secreto = 'JBSWY3DPEHPK3PXP'): string
    {
        return (new Google2FA)->getCurrentOtp($secreto);
    }

    public function test_sin_segundo_factor_solo_se_puede_configurarlo(): void
    {
        $u = User::factory()->create();

        $this->actingAs($u)->get('/panel')->assertRedirect('/cuenta/seguridad');

        // Para ver o configurar el segundo factor primero se confirma la contraseña.
        $this->actingAs($u)->get('/cuenta/seguridad')->assertRedirect('/user/confirm-password');
        $this->actingAs($u)->withSession(['auth.password_confirmed_at' => time()])->get('/cuenta/seguridad')
            ->assertOk()->assertSee('Es obligatoria');
    }

    public function test_el_cambio_de_clave_obligatorio_va_primero(): void
    {
        $u = User::factory()->debeCambiarClave()->create();

        $this->actingAs($u)->get('/panel')->assertRedirect('/cuenta/clave');
        $this->actingAs($u)->get('/cuenta/seguridad')->assertRedirect('/cuenta/clave');
        $this->actingAs($u)->get('/cuenta/clave')->assertOk();
    }

    public function test_configuracion_completa_del_segundo_factor(): void
    {
        $u = User::factory()->create();

        $this->actingAs($u)->withSession(['auth.password_confirmed_at' => time()]);
        $this->post('/user/two-factor-authentication')->assertRedirect();

        $u->refresh();
        $this->assertNotEmpty($u->two_factor_secret);
        $this->assertNull($u->two_factor_confirmed_at);

        // Mientras se configura se muestran el QR y los códigos de recuperación.
        $this->get('/cuenta/seguridad')->assertOk()->assertSee('<svg', false)->assertSee('códigos de recuperación');

        // Un código incorrecto no confirma.
        $this->post('/user/confirmed-two-factor-authentication', ['code' => '000000'])->assertSessionHasErrors();
        $this->assertNull($u->fresh()->two_factor_confirmed_at);

        $secreto = decrypt($u->two_factor_secret);
        $this->post('/user/confirmed-two-factor-authentication', ['code' => $this->codigoValido($secreto)]);
        $this->assertTrue($u->fresh()->tiene2faConfirmado());

        $this->get('/panel')->assertOk();
    }

    public function test_el_segundo_factor_confirmado_no_se_puede_desactivar_ni_regenerar_ni_consultar(): void
    {
        $u = User::factory()->con2fa()->create();
        $secreto = $u->two_factor_secret;

        $this->actingAs($u)->withSession(['auth.password_confirmed_at' => time()]);

        $this->delete('/user/two-factor-authentication')->assertForbidden();
        $this->post('/user/two-factor-authentication', ['force' => true])->assertForbidden();
        $this->post('/user/two-factor-recovery-codes')->assertForbidden();
        $this->get('/user/two-factor-secret-key')->assertForbidden();
        $this->get('/user/two-factor-qr-code')->assertForbidden();
        $this->get('/user/two-factor-recovery-codes')->assertForbidden();

        $this->assertSame($secreto, $u->fresh()->two_factor_secret);
        $this->assertDatabaseHas('audit_logs', ['accion' => '2fa.cambio_bloqueado']);
    }

    public function test_no_se_puede_desactivar_mientras_se_configura(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->withSession(['auth.password_confirmed_at' => time()]);

        $this->delete('/user/two-factor-authentication')->assertForbidden();
    }

    public function test_el_ingreso_con_segundo_factor_pide_el_codigo(): void
    {
        $u = User::factory()->con2fa()->create();

        $this->post('/login', ['email' => $u->email, 'password' => self::CLAVE])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();

        $this->get('/two-factor-challenge')->assertOk()->assertSee('Verificación en dos pasos');
        $this->post('/two-factor-challenge', ['code' => $this->codigoValido()])->assertRedirect('/panel');
        $this->assertAuthenticatedAs($u);
        $this->assertDatabaseHas('audit_logs', ['accion' => '2fa.ok', 'user_id' => $u->id]);
    }

    public function test_un_codigo_incorrecto_no_permite_ingresar(): void
    {
        $u = User::factory()->con2fa()->create();

        $this->post('/login', ['email' => $u->email, 'password' => self::CLAVE]);
        $this->post('/two-factor-challenge', ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['accion' => '2fa.fallido']);
    }

    public function test_un_codigo_de_recuperacion_sirve_una_sola_vez(): void
    {
        $u = User::factory()->con2fa()->create();

        $this->post('/login', ['email' => $u->email, 'password' => self::CLAVE]);
        $this->post('/two-factor-challenge', ['recovery_code' => 'aaaaaaaaaa-bbbbbbbbbb'])->assertRedirect('/panel');
        $this->assertAuthenticatedAs($u);

        $this->post('/logout');
        $this->post('/login', ['email' => $u->email, 'password' => self::CLAVE]);
        $this->post('/two-factor-challenge', ['recovery_code' => 'aaaaaaaaaa-bbbbbbbbbb'])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_el_desafio_tambien_tiene_limite_de_intentos(): void
    {
        $u = User::factory()->con2fa()->create();

        $this->post('/login', ['email' => $u->email, 'password' => self::CLAVE]);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/two-factor-challenge', ['code' => '11111'.$i]);
        }

        $this->post('/two-factor-challenge', ['code' => $this->codigoValido()])->assertStatus(429);
        $this->assertGuest();
    }
}
